<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\WeatherForecastHourlyQuery;
use App\ApiResource\WeatherForecastHourlyResult;
use App\ApiResource\WeatherForecastHourlySlot;
use App\Bridge\OpenMeteo\Message\FetchHourlyForecast;
use App\Bridge\OpenMeteo\MessageHandler\FetchHourlyForecastHandler;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\Geo;
use App\Weather\WeatherCode;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Backs the `weather_forecast_hourly` MCP tool: today's 06:00–20:00 hours for a coordinate
 * pair.
 *
 * Reuses the exact pipeline of the /hours web pages: same repository cache, and — on a miss
 * or a stale entry — the same FetchHourlyForecastHandler, invoked directly (synchronously)
 * instead of through the async messenger transport, because an MCP client waits for the
 * answer. The side effects (persisted forecast, Mercure publish) are shared with and
 * harmless to the web flow: they warm the cache for everyone.
 *
 * @implements ProcessorInterface<WeatherForecastHourlyQuery, WeatherForecastHourlyResult>
 */
final readonly class WeatherForecastHourlyProcessor implements ProcessorInterface
{
    /** Same grid precision as HourlyForecastPageRenderer / Mercure topics / the DB unique key. */
    private const int PRECISION = 2;

    public function __construct(
        private HourlyForecastRepository $repository,
        private FetchHourlyForecastHandler $fetchHourlyForecast,
        private ClockInterface $clock,
        private TranslatorInterface $translator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WeatherForecastHourlyResult
    {
        // validate: true ran the NotNull constraints before we get here.
        \assert(null !== $data->latitude && null !== $data->longitude);

        $position = new Geo(
            round($data->latitude, self::PRECISION),
            round($data->longitude, self::PRECISION),
        );

        $now = $this->clock->now();
        $today = $now->setTime(0, 0);

        $forecast = $this->repository->findOneForDay($position, $today);

        if (null === $forecast || $forecast->isStale($now)) {
            ($this->fetchHourlyForecast)(new FetchHourlyForecast($position, $today));
            $forecast = $this->repository->findOneForDay($position, $today);
        }

        if (null === $forecast) {
            throw new \RuntimeException(\sprintf('No forecast available for %s.', $today->format('Y-m-d')));
        }

        $slots = [];
        foreach ($forecast->slots as $slot) {
            $slots[] = new WeatherForecastHourlySlot(
                hour: $slot->hour,
                weatherCode: $slot->weatherCode,
                condition: $this->translator->trans(WeatherCode::tryFromCode($slot->weatherCode)->translationKey(), locale: 'fr'),
                temperature: round($slot->temperature, 1),
                windSpeed: round($slot->windSpeed, 1),
                windGust: round($slot->windGust, 1),
                windDirection: $slot->windDirection,
            );
        }

        return new WeatherForecastHourlyResult($position->latitude, $position->longitude, $today->format('Y-m-d'), $slots);
    }
}
