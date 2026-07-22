<?php

declare(strict_types=1);

namespace App\Tests\Bridge\GeoGouv\Command;

use App\Bridge\GeoGouv\Command\ImportCitiesCommand;
use App\Bridge\GeoGouv\GeoGouvCommuneFetcher;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Repository\SpotRepository;
use App\Slug\SlugGenerator;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ImportCitiesCommandTest extends KernelTestCase
{
    public function testImportsUpdatesInPlaceAndAvoidsSlugCollisions(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(SpotRepository::class);

        // A pre-existing club already owns the slug the first city would want.
        $repository->save(Spot::create('Charleville-Mézières 08000', 'charleville-mezieres-08000', new Geo(49.0, 4.0), SpotType::FFV_CLUB, postcode: '08000'));

        $tester = $this->tester([
            ['code' => '08105', 'nom' => 'Charleville-Mézières', 'codesPostaux' => ['08000'], 'centre' => ['type' => 'Point', 'coordinates' => [4.7196, 49.7735]], 'population' => 46428, 'codeDepartement' => '08'],
            ['code' => '69190', 'nom' => 'Sainte-Colombe', 'codesPostaux' => ['69580'], 'centre' => ['type' => 'Point', 'coordinates' => [4.8167, 45.8833]], 'population' => 2367, 'codeDepartement' => '69'],
        ]);

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        $cities = $repository->findAllCitiesIndexedByInseeCode();
        self::assertCount(2, $cities);

        $charleville = $cities['08105'] ?? self::fail('Charleville imported');
        // Deterministic name-postcode slug, suffixed because the club already took it.
        self::assertSame('charleville-mezieres-08000-2', $charleville->slug);
        self::assertSame(SpotType::CITY, $charleville->type);
        self::assertSame('08000', $charleville->postcode);
        self::assertSame('08105', $charleville->inseeCode);
        self::assertSame(49.7735, $charleville->position->latitude);

        $sainteColombe = $cities['69190'] ?? self::fail('Sainte-Colombe imported');
        self::assertSame('sainte-colombe-69580', $sainteColombe->slug);
    }

    public function testReRunIsIdempotentAndUpdatesInPlace(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $repository = $container->get(SpotRepository::class);

        $first = $this->tester([
            ['code' => '69190', 'nom' => 'Sainte-Colombe', 'codesPostaux' => ['69580'], 'centre' => ['type' => 'Point', 'coordinates' => [4.8167, 45.8833]], 'population' => 2367, 'codeDepartement' => '69'],
        ]);
        $first->execute([]);
        $first->assertCommandIsSuccessful();

        $preloaded = $repository->findAllCitiesIndexedByInseeCode();
        // All-numeric INSEE codes end up as int keys (PHP array key canonicalization).
        self::assertArrayHasKey(69190, $preloaded);
        $id = $preloaded[69190]->id;
        self::assertSame('sainte-colombe-69580', $preloaded[69190]->slug);

        // Re-run with IDENTICAL data: the slug must stay exactly the same (regression:
        // a by-value closure capture used to see the spot's own slug as taken and
        // bumped every unchanged city to a -2 suffix on each re-run).
        $rerun = $this->tester([
            ['code' => '69190', 'nom' => 'Sainte-Colombe', 'codesPostaux' => ['69580'], 'centre' => ['type' => 'Point', 'coordinates' => [4.8167, 45.8833]], 'population' => 2367, 'codeDepartement' => '69'],
        ]);
        $rerun->execute([]);
        $rerun->assertCommandIsSuccessful();
        $em->clear();
        $afterRerun = $repository->findAllCitiesIndexedByInseeCode();
        self::assertArrayHasKey(69190, $afterRerun);
        self::assertSame('sainte-colombe-69580', $afterRerun[69190]->slug);

        // Second run: renamed + relocated commune, same INSEE — must update, not duplicate.
        $second = $this->tester([
            ['code' => '69190', 'nom' => 'Sainte-Colombe-lès-Vienne', 'codesPostaux' => ['69580'], 'centre' => ['type' => 'Point', 'coordinates' => [4.8200, 45.8900]], 'population' => 2400, 'codeDepartement' => '69'],
        ]);
        $second->execute([]);
        $second->assertCommandIsSuccessful();

        $em->clear();
        $cities = $repository->findAllCitiesIndexedByInseeCode();
        self::assertCount(1, $cities);
        self::assertArrayHasKey(69190, $cities);
        $after = $cities[69190];
        self::assertTrue($id->equals($after->id), 'same row updated in place');
        self::assertSame('Sainte-Colombe-lès-Vienne', $after->name);
        self::assertSame('sainte-colombe-les-vienne-69580', $after->slug);
        self::assertSame(45.89, $after->position->latitude);
    }

    public function testNoPersistWritesNothing(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.Spot::class)->execute();

        $tester = $this->tester([
            ['code' => '69190', 'nom' => 'Sainte-Colombe', 'codesPostaux' => ['69580'], 'centre' => ['type' => 'Point', 'coordinates' => [4.8167, 45.8833]], 'population' => 2367, 'codeDepartement' => '69'],
        ]);
        $tester->execute(['--no-persist' => true]);
        $tester->assertCommandIsSuccessful();

        self::assertCount(0, $container->get(SpotRepository::class)->findAllCitiesIndexedByInseeCode());
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function tester(array $items): CommandTester
    {
        $container = static::getContainer();

        $fetcher = new GeoGouvCommuneFetcher(new MockHttpClient(
            new MockResponse(json_encode($items, \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
            'https://geo.api.gouv.fr',
        ));

        $command = new ImportCitiesCommand(
            $fetcher,
            $container->get(SpotRepository::class),
            $container->get(SlugGenerator::class),
            $container->get(EntityManagerInterface::class),
        );

        return new CommandTester($command);
    }
}
