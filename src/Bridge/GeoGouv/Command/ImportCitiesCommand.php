<?php

declare(strict_types=1);

namespace App\Bridge\GeoGouv\Command;

use App\Bridge\GeoGouv\Commune;
use App\Bridge\GeoGouv\GeoGouvCommuneFetcher;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\SpotRepository;
use App\Slug\SlugGenerator;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Imports French communes from geo.api.gouv.fr as city Spots (idempotent upsert keyed
 * on the INSEE code). Slugs follow the deterministic "name-postcode" scheme
 * (e.g. sainte-colombe-69580) so homonym communes never collide.
 *
 * Belgium/Luxembourg are not covered: geo.api.gouv.fr is France-only, and
 * Spot::normalizePostcode() rejects their 4-digit postcodes — a future import would
 * need its own bridge plus a country-scoped identity.
 */
#[AsCommand(
    name: 'app:cities:import',
    description: 'Import French communes (population floor, default 1000) as city Spots',
)]
final class ImportCitiesCommand extends Command
{
    private const int DEFAULT_MIN_POPULATION = 1000;
    private const int FLUSH_BATCH = 200;

    public function __construct(
        private readonly GeoGouvCommuneFetcher $fetcher,
        private readonly SpotRepository $spots,
        private readonly SlugGenerator $slugGenerator,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('min-population', null, InputOption::VALUE_REQUIRED, 'Only import communes with at least this population', (string) self::DEFAULT_MIN_POPULATION)
            ->addOption('dept', null, InputOption::VALUE_REQUIRED, 'Restrict to a single department code (e.g. 08, 2A, 971)')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Also write a file: json or csv', null)
            ->addOption('persist', null, InputOption::VALUE_NEGATABLE, 'Store imported communes as Spots', true);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // One-shot CLI import: the full-country payload (~35k communes, ~10 MB JSON)
        // plus ~9k managed entities does not fit the container's 128M default.
        ini_set('memory_limit', '512M');

        $io = new SymfonyStyle($input, $output);

        $rawMinPopulation = $input->getOption('min-population');
        $minPopulation = is_numeric($rawMinPopulation) ? (int) $rawMinPopulation : self::DEFAULT_MIN_POPULATION;
        $dept = $input->getOption('dept');

        $communes = $this->fetcher->fetchCommunes($minPopulation, \is_string($dept) ? $dept : null);
        usort($communes, static fn (Commune $a, Commune $b): int => $a->name <=> $b->name);

        $io->text(\sprintf('%d communes with population >= %d fetched.', \count($communes), $minPopulation));

        if (false !== $input->getOption('persist')) {
            [$created, $updated] = $this->persist($communes, $io);
            $io->success(\sprintf('%d cities imported as spots (%d created, %d updated)', \count($communes), $created, $updated));
        }

        $format = $input->getOption('format');
        if (\is_string($format)) {
            $path = $this->write($format, $communes);
            $io->success(\sprintf('%d communes written to %s', \count($communes), $path));
        } else {
            $io->success(\sprintf('%d communes found', \count($communes)));
        }

        return Command::SUCCESS;
    }

    /**
     * Upserts city spots from communes (idempotent — safe to run multiple times).
     * Existing cities (matched by INSEE code) are updated in-place; new ones are
     * created with deterministic "name-postcode" slugs (SlugGenerator suffixes on
     * the rare residual collision).
     *
     * @param list<Commune> $communes
     *
     * @return array{int, int} [created, updated]
     */
    private function persist(array $communes, SymfonyStyle $io): array
    {
        // Keyed preloads: 9k per-row lookups would crawl; two queries cover the run.
        $existingCities = $this->spots->findAllCitiesIndexedByInseeCode();

        /** @var array<string, true> $existingSlugs */
        $existingSlugs = $this->fetchAllSlugs();

        /** @var array<string, true> $used */
        $used = [];
        $created = 0;
        $updated = 0;

        $io->progressStart(\count($communes));
        foreach ($communes as $i => $commune) {
            $existing = $existingCities[$commune->inseeCode] ?? null;

            if (null !== $existing) {
                // Free the spot's own slug BEFORE building the closure: arrow functions
                // capture by value, so a closure created earlier would still see it as
                // taken and bump every unchanged city to a "-2" suffix on each re-run.
                unset($existingSlugs[$existing->slug]);
                $isTaken = fn (string $candidate): bool => isset($used[$candidate]) || isset($existingSlugs[$candidate]);

                $newSlug = $this->slugGenerator->generate(\sprintf('%s %s', $commune->name, $commune->postcode), $isTaken);
                $used[$newSlug] = true;
                $existing->update($commune->name, new Geo($commune->latitude, $commune->longitude), $newSlug, $commune->postcode);
                ++$updated;
            } else {
                $isTaken = fn (string $candidate): bool => isset($used[$candidate]) || isset($existingSlugs[$candidate]);
                $slug = $this->slugGenerator->generate(\sprintf('%s %s', $commune->name, $commune->postcode), $isTaken);
                $used[$slug] = true;

                $this->em->persist(Spot::create(
                    $commune->name,
                    $slug,
                    new Geo($commune->latitude, $commune->longitude),
                    SpotType::CITY,
                    null,
                    $commune->postcode,
                    inseeCode: $commune->inseeCode,
                ));
                ++$created;
            }

            if (0 === ($i + 1) % self::FLUSH_BATCH) {
                $this->em->flush();
            }
            $io->progressAdvance();
        }
        $this->em->flush();
        $io->progressFinish();

        return [$created, $updated];
    }

    /**
     * All existing spot slugs (every type): a city slug must not collide with a club
     * slug either — the slug column is globally unique.
     *
     * @return array<string, true>
     */
    private function fetchAllSlugs(): array
    {
        $qb = $this->em->createQueryBuilder();
        $qb->select('s.slug')->from(Spot::class, 's');

        /** @var list<array{slug: string}> $result */
        $result = $qb->getQuery()->getArrayResult();

        /** @var array<string, true> $slugs */
        $slugs = [];
        foreach ($result as ['slug' => $slug]) {
            $slugs[$slug] = true;
        }

        return $slugs;
    }

    /**
     * @param list<Commune> $communes
     */
    private function write(string $format, array $communes): string
    {
        $dir = \dirname(__DIR__, 4).'/var';

        if ('csv' === $format) {
            $path = $dir.'/cities.csv';
            $handle = fopen($path, 'w');
            if (false === $handle) {
                throw new \RuntimeException(\sprintf('Cannot write to "%s".', $path));
            }
            fputcsv($handle, ['insee', 'name', 'latitude', 'longitude', 'postcode', 'population', 'department'], escape: '');
            foreach ($communes as $c) {
                fputcsv($handle, [$c->inseeCode, $c->name, $c->latitude, $c->longitude, $c->postcode, $c->population, $c->departmentCode], escape: '');
            }
            fclose($handle);

            return $path;
        }

        if ('json' === $format) {
            $path = $dir.'/cities.json';
            file_put_contents($path, json_encode($communes, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR));

            return $path;
        }

        throw new \InvalidArgumentException(\sprintf('Unknown format "%s" (use json or csv).', $format));
    }
}
