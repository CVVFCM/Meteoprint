<?php

declare(strict_types=1);

namespace App\Tests\Bridge\OpenMeteo\MessageHandler;

use App\Bridge\OpenMeteo\Message\FetchHourlyForecast;
use App\Bridge\OpenMeteo\MessageHandler\FetchHourlyForecastHandler;
use App\Bridge\OpenMeteo\OpenMeteoClient;
use App\Entity\HourlyForecast;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Twig\Environment;

final class FetchHourlyForecastHandlerTest extends KernelTestCase
{
    public function testFetchesPersistsAndPublishes(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $position = new Geo(48.85, 2.35);
        $day = new \DateTimeImmutable('2026-06-17');

        $client = new OpenMeteoClient(new MockHttpClient(
            new MockResponse(json_encode($this->forecastBody(), \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
            'https://api.open-meteo.com',
        ));

        $published = null;
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::once())
            ->method('publish')
            ->willReturnCallback(function (Update $update) use (&$published): string {
                $published = $update;

                return 'id';
            });

        $handler = new FetchHourlyForecastHandler(
            $client,
            $container->get(HourlyForecastRepository::class),
            $hub,
            $container->get(Environment::class),
            new MockClock(new \DateTimeImmutable('2026-06-17 10:00:00')),
        );

        $handler(new FetchHourlyForecast($position, $day));

        $stored = $container->get(HourlyForecastRepository::class)->findOneForDay($position, $day);
        self::assertNotNull($stored, 'Hourly forecast row was persisted and is retrievable by position+day');
        self::assertSame(range(6, 20), array_map(static fn (ForecastSlot $s): int => $s->hour, $stored->slots));

        $nine = $stored->slots[3] ?? null;
        self::assertNotNull($nine);
        self::assertSame(9, $nine->hour);
        self::assertSame(1, $nine->weatherCode);
        self::assertTrue($nine->isDay);
        self::assertSame(10.9, $nine->temperature);
        self::assertSame(14.0, $nine->windSpeed);
        self::assertSame(90, $nine->windDirection);
        self::assertSame(23.0, $nine->windGust);

        self::assertNotNull($published);
        self::assertSame(['forecast/hourly/48.85/2.35'], $published->getTopics());
        // The Turbo target id is keyed in UTC (Paris midnight converts to the previous UTC day).
        self::assertStringContainsString('forecast-hours-'.$day->setTimezone(new \DateTimeZone('UTC'))->format('Ymd'), $published->getData());
        self::assertStringContainsString('06:00', $published->getData());
        self::assertStringContainsString('20:00', $published->getData());
        self::assertStringContainsString('Plutôt dégagé', $published->getData());
        self::assertStringContainsString('Pluie modérée', $published->getData());
    }

    public function testFallsBackToDefaultModelWhenWeatherCodeSeriesIsMissing(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $position = new Geo(48.39, -4.49);
        $day = new \DateTimeImmutable('2026-06-17');

        $client = new OpenMeteoClient(new MockHttpClient([
            new MockResponse(json_encode($this->forecastBodyWithoutWeatherCodes(), \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
            new MockResponse(json_encode($this->fallbackWeatherBody(), \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
        ], 'https://api.open-meteo.com'));

        $published = null;
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::once())
            ->method('publish')
            ->willReturnCallback(function (Update $update) use (&$published): string {
                $published = $update;

                return 'id';
            });

        $handler = new FetchHourlyForecastHandler(
            $client,
            $container->get(HourlyForecastRepository::class),
            $hub,
            $container->get(Environment::class),
            new MockClock(new \DateTimeImmutable('2026-06-17 10:00:00')),
        );

        $handler(new FetchHourlyForecast($position, $day));

        $stored = $container->get(HourlyForecastRepository::class)->findOneForDay($position, $day);
        self::assertNotNull($stored);
        self::assertSame(array_fill(0, 15, 3), array_map(static fn (ForecastSlot $s): int => $s->weatherCode, $stored->slots));
        self::assertSame(array_fill(0, 15, true), array_map(static fn (ForecastSlot $s): bool => $s->isDay, $stored->slots));

        self::assertNotNull($published);
        self::assertStringContainsString('Couvert', $published->getData());
    }

    /**
     * @return array<string, mixed>
     */
    private function forecastBody(): array
    {
        $times = $codes = $isDay = $temperatures = $windSpeeds = $windDirections = $windGusts = [];
        for ($hour = 0; $hour < 24; ++$hour) {
            $times[] = \sprintf('2026-06-17T%02d:00', $hour);
            $codes[] = match ($hour) {
                9 => 1,
                12 => 63,
                15 => 95,
                19 => 3,
                default => 0,
            };
            $isDay[] = $hour >= 7 && $hour < 23 ? 1 : 0;
            $temperatures[] = 10 + $hour * 0.1;
            $windSpeeds[] = 5 + $hour;
            $windDirections[] = ($hour * 10) % 360;
            $windGusts[] = 14 + $hour;
        }

        return [
            'latitude' => 48.85,
            'longitude' => 2.35,
            'hourly' => [
                'time' => $times,
                'weather_code' => $codes,
                'is_day' => $isDay,
                'temperature_2m' => $temperatures,
                'wind_speed_10m' => $windSpeeds,
                'wind_direction_10m' => $windDirections,
                'wind_gusts_10m' => $windGusts,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function forecastBodyWithoutWeatherCodes(): array
    {
        $times = $temperatures = $windSpeeds = $windDirections = $windGusts = [];
        for ($hour = 0; $hour < 24; ++$hour) {
            $times[] = \sprintf('2026-06-17T%02d:00', $hour);
            $temperatures[] = 10 + $hour * 0.1;
            $windSpeeds[] = 5 + $hour;
            $windDirections[] = ($hour * 10) % 360;
            $windGusts[] = 14 + $hour;
        }

        return [
            'latitude' => 48.39,
            'longitude' => -4.49,
            'hourly' => [
                'time' => $times,
                'weather_code' => array_fill(0, 24, null),
                'is_day' => array_fill(0, 24, null),
                'temperature_2m' => $temperatures,
                'wind_speed_10m' => $windSpeeds,
                'wind_direction_10m' => $windDirections,
                'wind_gusts_10m' => $windGusts,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackWeatherBody(): array
    {
        $times = [];
        for ($hour = 0; $hour < 24; ++$hour) {
            $times[] = \sprintf('2026-06-17T%02d:00', $hour);
        }

        return [
            'latitude' => 48.39,
            'longitude' => -4.49,
            'hourly' => [
                'time' => $times,
                'weather_code' => array_fill(0, 24, 3),
                'is_day' => array_fill(0, 24, 1),
            ],
        ];
    }
}
