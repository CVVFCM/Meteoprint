<?php

declare(strict_types=1);

namespace App\Bridge\GeoGouv;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches French communes from the official geo.api.gouv.fr "Découpage administratif"
 * API (no key, one request for the whole country — ~35k items, ~10 MB of JSON; this is
 * only ever used by the CLI import command).
 *
 * Communes are returned at commune level only: Paris/Lyon/Marseille come back as single
 * communes (75056/69123/13055) with their full postcode lists, without arrondissements.
 */
final readonly class GeoGouvCommuneFetcher
{
    private const string FIELDS = 'nom,code,codesPostaux,centre,population,codeDepartement';

    public function __construct(
        private HttpClientInterface $geoGouvClient,
    ) {
    }

    /**
     * Returns every commune with at least $minPopulation inhabitants and a usable
     * postcode + centre point; malformed or below-threshold entries are skipped.
     *
     * @return list<Commune>
     */
    public function fetchCommunes(int $minPopulation, ?string $departmentCode = null): array
    {
        $response = $this->geoGouvClient->request('GET', '/communes', [
            'query' => [
                'fields' => self::FIELDS,
                'format' => 'json',
            ],
        ]);

        /** @var list<array<string, mixed>> $items */
        $items = $response->toArray();

        $communes = [];
        foreach ($items as $item) {
            $commune = $this->parse($item);
            if (null === $commune) {
                continue;
            }
            if ($commune->population < $minPopulation) {
                continue;
            }
            if (null !== $departmentCode && $commune->departmentCode !== $departmentCode) {
                continue;
            }

            $communes[] = $commune;
        }

        return $communes;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function parse(array $item): ?Commune
    {
        $inseeCode = $item['code'] ?? null;
        $name = $item['nom'] ?? null;
        if (!\is_string($inseeCode) || 5 !== \strlen($inseeCode) || !\is_string($name) || '' === $name) {
            return null;
        }

        $postcode = $this->postcode($item['codesPostaux'] ?? null);
        if (null === $postcode) {
            return null;
        }

        $centre = $item['centre'] ?? null;
        if (!\is_array($centre)) {
            return null;
        }

        // GeoJSON Point: coordinates are [longitude, latitude] — NOT [lat, lng].
        $coordinates = $centre['coordinates'] ?? null;
        if (!\is_array($coordinates) || !isset($coordinates[0], $coordinates[1])
            || !is_numeric($coordinates[0]) || !is_numeric($coordinates[1])) {
            return null;
        }

        $population = $item['population'] ?? null;
        if (!is_numeric($population)) {
            return null;
        }

        $departmentCode = $item['codeDepartement'] ?? null;

        return new Commune(
            inseeCode: $inseeCode,
            name: $name,
            latitude: (float) $coordinates[1],
            longitude: (float) $coordinates[0],
            postcode: $postcode,
            population: (int) $population,
            departmentCode: \is_string($departmentCode) ? $departmentCode : null,
        );
    }

    /**
     * First valid 5-digit postcode of the commune (same validation rule as the
     * FFVoile scraper and Spot::normalizePostcode()).
     */
    private function postcode(mixed $codesPostaux): ?string
    {
        if (!\is_array($codesPostaux)) {
            return null;
        }

        foreach ($codesPostaux as $candidate) {
            if (\is_string($candidate) && 1 === preg_match('/^\d{5}$/', $candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
