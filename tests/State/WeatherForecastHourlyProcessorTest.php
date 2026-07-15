<?php

declare(strict_types=1);

namespace App\Tests\State;

use ApiPlatform\Metadata\McpTool;
use App\ApiResource\WeatherForecastHourlyQuery;
use App\Bridge\OpenMeteo\MessageHandler\FetchHourlyForecastHandler;
use App\Bridge\OpenMeteo\OpenMeteoClient;
use App\Entity\HourlyForecast;
use App\Repository\HourlyForecastRepository;
use App\State\WeatherForecastHourlyProcessor;
use App\ValueObject\ForecastSlot;
use App\ValueObject\Geo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

final class WeatherForecastHourlyProcessorTest extends KernelTestCase
{
    public function testMapsCachedForecastAndRoundsCoordinatesWithoutFetching(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $clock = new MockClock(new \DateTimeImmutable('2026-06-17 10:00:00'));
        $position = new Geo(48.86, 2.35);
        $repository = $container->get(HourlyForecastRepository::class);
        $repository->save(HourlyForecast::create($position, new \DateTimeImmutable('2026-06-17'), $this->slots(), $clock->now()));

        // Zero queued responses: any fetch attempt would throw — asserts the cache-hit path.
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::never())->method('publish');
        $processor = $this->processor($repository, new MockHttpClient([]), $hub, $clock);

        $query = new WeatherForecastHourlyQuery();
        $query->latitude = 48.8566;
        $query->longitude = 2.3522;

        $result = $processor->process($query, new McpTool());

        self::assertSame(48.86, $result->latitude);
        self::assertSame(2.35, $result->longitude);
        self::assertSame('2026-06-17', $result->date);
        self::assertSame(range(6, 20), array_map(static fn ($s): int => $s->hour, $result->slots));

        $slot = $result->slots[3] ?? self::fail('09:00 slot is present');
        self::assertSame(9, $slot->hour);
        self::assertSame(1, $slot->weatherCode);
        self::assertSame('Plutôt dégagé', $slot->condition);
        self::assertSame(14.5, $slot->temperature);
        self::assertSame(14.0, $slot->windSpeed);
        self::assertSame(23.0, $slot->windGust);
        self::assertSame(90, $slot->windDirection);
    }

    public function testFetchesSynchronouslyOnCacheMiss(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $em = $container->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM '.HourlyForecast::class)->execute();

        $clock = new MockClock(new \DateTimeImmutable('2026-06-17 10:00:00'));
        $httpClient = new MockHttpClient([
            new MockResponse(json_encode($this->forecastBody('2026-06-17'), \JSON_THROW_ON_ERROR), [
                'response_headers' => ['content-type' => 'application/json'],
            ]),
        ], 'https://api.open-meteo.com');

        // The fetch path publishes one Mercure update (shared web pipeline).
        $hub = $this->createMock(HubInterface::class);
        $hub->expects(self::once())->method('publish')->willReturn('id');
        $repository = $container->get(HourlyForecastRepository::class);
        $processor = $this->processor($repository, $httpClient, $hub, $clock);

        $query = new WeatherForecastHourlyQuery();
        $query->latitude = 48.85;
        $query->longitude = 2.35;

        $result = $processor->process($query, new McpTool());

        self::assertSame('2026-06-17', $result->date);
        self::assertSame(range(6, 20), array_map(static fn ($s): int => $s->hour, $result->slots));
        self::assertSame('Plutôt dégagé', ($result->slots[3] ?? self::fail('09:00 slot is present'))->condition);

        $stored = $repository->findOneForDay(new Geo(48.85, 2.35), new \DateTimeImmutable('2026-06-17'));
        self::assertNotNull($stored, 'The synchronous fetch persisted the forecast for the web cache too');
    }

    private function processor(HourlyForecastRepository $repository, MockHttpClient $httpClient, HubInterface $hub, MockClock $clock): WeatherForecastHourlyProcessor
    {
        $container = static::getContainer();

        $handler = new FetchHourlyForecastHandler(
            new OpenMeteoClient($httpClient),
            $repository,
            $hub,
            $container->get(Environment::class),
            $clock,
        );

        return new WeatherForecastHourlyProcessor(
            $repository,
            $handler,
            $clock,
            $container->get(TranslatorInterface::class),
        );
    }

    /**
     * @return list<ForecastSlot>
     */
    private function slots(): array
    {
        $slots = [];
        for ($hour = 6; $hour <= 20; ++$hour) {
            $slots[] = new ForecastSlot(
                hour: $hour,
                weatherCode: 9 === $hour ? 1 : 0,
                temperature: 10.0 + $hour * 0.5,
                windSpeed: 5.0 + $hour,
                windDirection: ($hour * 10) % 360,
                windGust: 14.0 + $hour,
            );
        }

        return $slots;
    }

    /**
     * @return array<string, mixed>
     */
    private function forecastBody(string $date): array
    {
        $times = $codes = $isDay = $temperatures = $windSpeeds = $windDirections = $windGusts = [];
        for ($hour = 0; $hour < 24; ++$hour) {
            $times[] = \sprintf('%sT%02d:00', $date, $hour);
            $codes[] = match ($hour) {
                9 => 1,
                12 => 63,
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
}
