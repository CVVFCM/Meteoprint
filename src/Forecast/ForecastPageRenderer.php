<?php

declare(strict_types=1);

namespace App\Forecast;

use App\Bridge\OpenMeteo\Exception\OpenMeteoExceptionInterface;
use App\Bridge\OpenMeteo\Message\FetchForecast;
use App\Bridge\OpenMeteo\MessageHandler\FetchForecastHandler;
use App\Entity\Spot;
use App\Geocoding\ReverseGeocoder;
use App\Repository\ForecastRepository;
use App\ValueObject\Geo;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

final readonly class ForecastPageRenderer
{
    /**
     * Meteo-France seamless keeps high-resolution local detail; 2 decimals (~1.1 km) is enough
     * and keeps geocoder/cache keys stable.
     */
    private const int PRECISION = 2;

    public function __construct(
        private Environment $twig,
        private ForecastRepository $repository,
        private FetchForecastHandler $fetchForecast,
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
        $fetchFailed = false;
        $staleAt = null;

        $days = [];
        foreach ([$today, $today->modify('+1 day')] as $day) {
            $forecast = $this->repository->findOneForDay($position, $day);

            // Missing or stale: fetch synchronously (short HTTP timeout bounds the wait),
            // then re-read — the handler persisted the fresh row.
            if (null === $forecast || $forecast->isStale($now)) {
                try {
                    ($this->fetchForecast)(new FetchForecast($position, $day));
                    $forecast = $this->repository->findOneForDay($position, $day);
                } catch (OpenMeteoExceptionInterface $e) {
                    $this->logger->warning('Forecast fetch failed, rendering without fresh data.', [
                        'day' => $day->format('Y-m-d'),
                        'exception' => $e,
                    ]);
                }
            }

            if (null === $forecast || $forecast->isStale($now)) {
                // Still nothing fresh (fetch failed, or the API returned no hourly block):
                // render what we have, uncached, so the next visitor retries.
                $fetchFailed = true;
            } else {
                // Track the earliest staleness deadline across the displayed days.
                $deadline = $forecast->staleAt();
                if (null === $staleAt || $deadline < $staleAt) {
                    $staleAt = $deadline;
                }
            }

            $days[] = ['day' => $day, 'forecast' => $forecast];
        }

        // No fresh data to show: dedicated storm page, 503 so crawlers retry later.
        // Never cached (no public headers), so the next visit re-attempts the fetch.
        if ($fetchFailed) {
            return new Response(
                $this->twig->render('error/weather_unavailable.html.twig'),
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Retry-After' => '60'],
            );
        }

        $address = null === $spot
            ? $this->reverseGeocoder->address($position, $this->localeSwitcher->getLocale())
            : null;

        // AMP is only wired for saved spots.
        $amphtml = !$amp && null !== $spot
            ? $this->urlGenerator->generate('forecast_spot_amp', ['slug' => $spot->slug], UrlGeneratorInterface::ABSOLUTE_URL)
            : null;

        $template = $amp ? 'forecast/index.amp.html.twig' : 'forecast/index.html.twig';

        $response = new Response($this->twig->render($template, [
            'address' => $address,
            'amphtml' => $amphtml,
            'days' => $days,
            'position' => $position,
            'spot' => $spot,
        ]));

        // Cache only when fully fresh: public for the remaining freshness window, so Souin
        // serves it until the forecast goes stale (≤ 1 h after it was fetched).
        if (null !== $staleAt) {
            $maxAge = max(0, $staleAt->getTimestamp() - $now->getTimestamp());
            $response->setPublic();
            $response->setMaxAge($maxAge);
            $response->setSharedMaxAge($maxAge);
        }

        return $response;
    }
}
