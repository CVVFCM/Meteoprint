<?php

declare(strict_types=1);

namespace App\Tests\Weather;

use App\Weather\Wind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WindTest extends TestCase
{
    /**
     * @return iterable<string, array{float, string}>
     */
    public static function degreesToCardinal(): iterable
    {
        yield 'north' => [0.0, 'N'];
        yield 'north wrap-around high side' => [354.0, 'N'];
        yield 'north-east' => [45.0, 'NE'];
        yield 'east' => [90.0, 'E'];
        yield 'south-west is French SO' => [225.0, 'SO'];
        yield 'west is French O' => [270.0, 'O'];
        yield 'boundary rounds to nearest point' => [236.0, 'SO'];
        yield 'north-west is French NO' => [315.0, 'NO'];
        yield 'full circle' => [360.0, 'N'];
        yield 'negative bearing normalizes' => [-90.0, 'O'];
    }

    #[DataProvider('degreesToCardinal')]
    public function testCardinal(float $degrees, string $expectedPoint): void
    {
        self::assertSame($expectedPoint, Wind::cardinal($degrees));
    }

    /**
     * @return iterable<string, array{float, int, int, int}>
     */
    public static function knotsToBarbs(): iterable
    {
        yield 'calm' => [0.0, 0, 0, 0];
        yield 'under half rounds to calm' => [2.0, 0, 0, 0];
        yield 'light air half feather' => [4.0, 0, 0, 1];
        yield 'one full feather' => [10.0, 0, 1, 0];
        yield 'twelve knots rounds down to one full feather' => [12.0, 0, 1, 0];
        yield 'thirteen knots rounds up to full + half' => [13.0, 0, 1, 1];
        yield 'fifteen knots: full + half' => [15.0, 0, 1, 1];
        yield 'eighteen knots rounds to twenty' => [18.0, 0, 2, 0];
        yield 'twenty-five knots' => [25.0, 0, 2, 1];
        yield 'gale force' => [35.0, 0, 3, 1];
        yield 'one pennant' => [50.0, 1, 0, 0];
        yield 'pennant plus feathers' => [65.0, 1, 1, 1];
    }

    #[DataProvider('knotsToBarbs')]
    public function testBarbs(float $knots, int $pennants, int $fulls, int $halfs): void
    {
        self::assertSame(
            ['pennants' => $pennants, 'fulls' => $fulls, 'halfs' => $halfs],
            Wind::barbs($knots),
        );
    }
}
