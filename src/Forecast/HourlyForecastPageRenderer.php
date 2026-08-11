<?php

declare(strict_types=1);

namespace App\Forecast;

use App\Bridge\OpenMeteo\Exception\OpenMeteoExceptionInterface;
use App\Bridge\OpenMeteo\Message\FetchHourlyForecast;
use App\Bridge\OpenMeteo\MessageHandler\FetchHourlyForecastHandler;
use App\Entity\Spot;
use App\Geocoding\ReverseGeocoder;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\Geo;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

final readonly class HourlyForecastPageRenderer
{
    /**
     * Meteo-France seamless keeps high-resolution local detail; 2 decimals (~1.1 km) is enough
     * and keeps geocoder/cache keys stable.
     */
    private const int PRECISION = 2;

    public function __construct(
        private Environment $twig,
        private HourlyForecastRepository $repository,
        private FetchHourlyForecastHandler $fetchHourlyForecast,
        private ClockInterface $clock,
        private ReverseGeocoder $reverseGeocoder,
        private LocaleSwitcher $localeSwitcher,
        private UrlGeneratorInterface $urlGenerator,
        private LoggerInterface $logger,
    ) {
    }

    public function render(Geo $rawPosition, ?Spot $spot = null, bool $amp = false): Response
    {
        $position = new Geo(
            round($rawPosition->latitude, self::PRECISION),
            round($rawPosition->longitude, self::PRECISION),
        );
        $now = $this->clock->now();
        $today = $now->setTime(0, 0);

        $forecast = $this->repository->findOneForDay($position, $today);

        // Missing or stale: fetch synchronously (short HTTP timeout bounds the wait),
        // then re-read — the handler persisted the fresh row.
        if (null === $forecast || $forecast->isStale($now)) {
            try {
                ($this->fetchHourlyForecast)(new FetchHourlyForecast($position, $today));
                $forecast = $this->repository->findOneForDay($position, $today);
            } catch (OpenMeteoExceptionInterface $e) {
                $this->logger->warning('Hourly forecast fetch failed, rendering without fresh data.', [
                    'day' => $today->format('Y-m-d'),
                    'exception' => $e,
                ]);
            }
        }

        // No fresh data to show: dedicated storm page, 503 so crawlers retry later.
        // Never cached (no public headers), so the next visit re-attempts the fetch.
        if (null === $forecast || $forecast->isStale($now)) {
            return new Response(
                $this->twig->render('error/weather_unavailable.html.twig'),
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Retry-After' => '60'],
            );
        }

        $staleAt = $forecast->staleAt();

        $address = null === $spot
            ? $this->reverseGeocoder->address($position, $this->localeSwitcher->getLocale())
            : null;

        // AMP is only wired for saved spots.
        $amphtml = !$amp && null !== $spot
            ? $this->urlGenerator->generate('forecast_spot_hours_amp', ['slug' => $spot->slug], UrlGeneratorInterface::ABSOLUTE_URL)
            : null;

        $template = $amp ? 'forecast/hours.amp.html.twig' : 'forecast/hours.html.twig';

        $response = new Response($this->twig->render($template, [
            'address' => $address,
            'amphtml' => $amphtml,
            'day' => $today,
            'forecast' => $forecast,
            'position' => $position,
            'spot' => $spot,
        ]));

        // Fully fresh here (the miss/stale path returned above): public for the remaining
        // freshness window, so Souin serves it until the forecast goes stale (≤ 1 h).
        $maxAge = max(0, $staleAt->getTimestamp() - $now->getTimestamp());
        $response->setPublic();
        $response->setMaxAge($maxAge);
        $response->setSharedMaxAge($maxAge);

        return $response;
    }
}
