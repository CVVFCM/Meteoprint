<?php

declare(strict_types=1);

namespace App\Tests\Bridge\GeoGouv;

use App\Bridge\GeoGouv\GeoGouvCommuneFetcher;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GeoGouvCommuneFetcherTest extends TestCase
{
    public function testFetchesFiltersAndParsesCommunes(): void
    {
        $fetcher = new GeoGouvCommuneFetcher(self::client([
            // Kept: exactly at the population floor; GeoJSON coordinates are [lng, lat].
            self::commune('08105', 'Charleville-Mézières', [4.7196, 49.7735], ['08000'], 1000, '08'),
            // Skipped: below the floor.
            self::commune('08004', 'Aiglemont', [4.7900, 49.7800], ['08090'], 999, '08'),
            // Skipped: no usable postcode.
            self::commune('08999', 'Sans-Code-Postal', [4.0, 49.0], [], 5000, '08'),
            // Skipped: no centre point.
            ['code' => '08998', 'nom' => 'Sans-Centre', 'codesPostaux' => ['08000'], 'population' => 5000, 'codeDepartement' => '08'],
            // Kept: another department.
            self::commune('69190', 'Sainte-Colombe', [4.8167, 45.8833], ['69580'], 2367, '69'),
        ]));

        $communes = $fetcher->fetchCommunes(1000);

        self::assertCount(2, $communes);
        $first = $communes[0];
        self::assertSame('08105', $first->inseeCode);
        self::assertSame('Charleville-Mézières', $first->name);
        self::assertSame(49.7735, $first->latitude);
        self::assertSame(4.7196, $first->longitude);
        self::assertSame('08000', $first->postcode);
        self::assertSame(1000, $first->population);
        self::assertSame('08', $first->departmentCode);
    }

    public function testDepartmentFilter(): void
    {
        $fetcher = new GeoGouvCommuneFetcher(self::client([
            self::commune('08105', 'Charleville-Mézières', [4.7196, 49.7735], ['08000'], 46428, '08'),
            self::commune('69190', 'Sainte-Colombe', [4.8167, 45.8833], ['69580'], 2367, '69'),
        ]));

        $communes = $fetcher->fetchCommunes(1000, '69');

        self::assertCount(1, $communes);
        self::assertSame('69190', $communes[0]->inseeCode);
    }

    public function testFirstValidPostcodeIsUsed(): void
    {
        $fetcher = new GeoGouvCommuneFetcher(self::client([
            self::commune('75056', 'Paris', [2.3470, 48.8589], ['75001', '75002', '75003'], 2145906, '75'),
        ]));

        $communes = $fetcher->fetchCommunes(1000);

        self::assertCount(1, $communes);
        self::assertSame('75001', $communes[0]->postcode);
    }

    /**
     * @param list<float>  $coordinates
     * @param list<string> $codesPostaux
     *
     * @return array<string, mixed>
     */
    private static function commune(string $code, string $nom, array $coordinates, array $codesPostaux, int $population, string $dept): array
    {
        return [
            'code' => $code,
            'nom' => $nom,
            'codesPostaux' => $codesPostaux,
            'centre' => ['type' => 'Point', 'coordinates' => $coordinates],
            'population' => $population,
            'codeDepartement' => $dept,
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private static function client(array $items): MockHttpClient
    {
        return new MockHttpClient(
            new MockResponse(json_encode($items, \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
            'https://geo.api.gouv.fr',
        );
    }
}
