<?php

declare(strict_types=1);

namespace App\Tests\Weather;

use App\Weather\WeatherCode;
use PHPUnit\Framework\TestCase;

final class WeatherCodeIconNameTest extends TestCase
{
    public function testEveryCodeMapsToAnExistingIconTemplate(): void
    {
        $templatesDir = \dirname(__DIR__, 2).'/templates/weather/icons';

        foreach (WeatherCode::cases() as $code) {
            foreach ([true, false] as $isDay) {
                $name = $code->iconName($isDay);
                self::assertMatchesRegularExpression('/^[a-z][a-z-]*$/', $name);
                self::assertFileExists(\sprintf('%s/%s.svg.twig', $templatesDir, $name));
            }
        }
    }

    public function testDayNightVariants(): void
    {
        self::assertSame('clear-day', WeatherCode::CLEAR->iconName(true));
        self::assertSame('clear-night', WeatherCode::CLEAR->iconName(false));
        self::assertSame('partly-cloudy-night', WeatherCode::PARTLY_CLOUDY->iconName(false));
        self::assertSame('unknown', WeatherCode::UNKNOWN->iconName());
        self::assertSame('rain', WeatherCode::RAIN_SHOWERS_VIOLENT->iconName());
        self::assertSame('thunderstorm', WeatherCode::THUNDERSTORM_HEAVY_HAIL->iconName(false));
    }
}
