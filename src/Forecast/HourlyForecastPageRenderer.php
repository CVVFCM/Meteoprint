<?php

declare(strict_types=1);

namespace App\Forecast;

use App\Bridge\OpenMeteo\Message\FetchHourlyForecast;
use App\Entity\Spot;
use App\Geocoding\ReverseGeocoder;
use App\Repository\HourlyForecastRepository;
use App\ValueObject\Geo;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

final readonly class HourlyForecastPageRenderer
{
    /**
     * Meteo-France seamless keeps high-resolution local detail; 2 decimals (~1.1 km) is enough
     * and keeps geocoder/topic/cache keys stable.
     */
    private const int PRECISION = 2;
    private const string REPLAY_CURSOR_EVENT_TYPE = 'forecast.cursor';

    public function __construct(
        private Environment $twig,
        private HourlyForecastRepository $repository,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
        private HubInterface $hub,
        private ReverseGeocoder $reverseGeocoder,
        private LocaleSwitcher $localeSwitcher,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function render(Geo $rawPosition, ?Spot $spot = null, bool $amp = false): Response
    {
        $position = new Geo(
            round($rawPosition->latitude, self::PRECISION),
            round($rawPosition->longitude, self::PRECISION),
        );
        $topic = HourlyForecastChannel::topic($position);
        $now = $this->clock->now();
        $today = $now->setTime(0, 0);
        $lastEventId = null;
        $live = false;
        $staleAt = null;

        $forecast = $this->repository->findOneForDay($position, $today);

        if (null === $forecast || $forecast->isStale($now)) {
            // Only when something is actually being fetched: publish a replay cursor so the
            // client can catch the fetch-complete update via Last-Event-ID. Fresh pages need
            // no stream replay (avoids resurrecting stale history). The Turbo target id is
            // keyed in UTC in the template, so it matches the worker's publish regardless of
            // process timezone.
            $lastEventId = $this->hub->publish(new Update(
                $topic,
                type: self::REPLAY_CURSOR_EVENT_TYPE,
            ));
            $this->bus->dispatch(new FetchHourlyForecast($position, $today));
            $live = true;
        } else {
            $staleAt = $forecast->staleAt();
        }

        // AMP carries no custom JS, so it can't run the live stream. Serve AMP only for a
        // fully fresh (cacheable) page; while a fetch is pending, redirect to the canonical
        // page so a JS client gets the live updates. AMP is only wired for saved spots.
        if ($amp && $live && null !== $spot) {
            return new RedirectResponse(
                $this->urlGenerator->generate('forecast_spot_hours', ['slug' => $spot->slug]),
            );
        }

        $address = null === $spot
            ? $this->reverseGeocoder->address($position, $this->localeSwitcher->getLocale())
            : null;

        // Advertise the AMP variant only when the canonical page is fresh (so the linked AMP
        // page won't itself redirect) and indexable (saved spots only).
        $amphtml = !$amp && !$live && null !== $spot
            ? $this->urlGenerator->generate('forecast_spot_hours_amp', ['slug' => $spot->slug], UrlGeneratorInterface::ABSOLUTE_URL)
            : null;

        $template = $amp ? 'forecast/hours.amp.html.twig' : 'forecast/hours.html.twig';

        $response = new Response($this->twig->render($template, [
            'address' => $address,
            'amphtml' => $amphtml,
            'day' => $today,
            'forecast' => $forecast,
            'lastEventId' => $lastEventId,
            'live' => $live,
            'position' => $position,
            'spot' => $spot,
            'topic' => $topic,
        ]));

        // Cache only when fully fresh (no loading state, no Set-Cookie from the stream):
        // public for the remaining freshness window, so Souin serves it until the
        // forecast goes stale (≤ 1 h after it was fetched). $staleAt is only set on the
        // fresh (non-live) path, so it doubles as the "not live" flag.
        if (null !== $staleAt) {
            $maxAge = max(0, $staleAt->getTimestamp() - $now->getTimestamp());
            $response->setPublic();
            $response->setMaxAge($maxAge);
            $response->setSharedMaxAge($maxAge);
        }

        return $response;
    }
}
