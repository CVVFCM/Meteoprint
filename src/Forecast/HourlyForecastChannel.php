<?php

declare(strict_types=1);

namespace App\Forecast;

use App\ValueObject\Geo;

/**
 * Single source of truth for the Mercure topic an hourly forecast page subscribes to and
 * the handler publishes to. The "hourly" segment keeps the topic disjoint from the daily
 * channel (a latitude never renders as that literal), and coordinates are formatted at a
 * fixed precision so subscriber and publisher always agree on the exact topic string.
 */
final class HourlyForecastChannel
{
    public static function topic(Geo $position): string
    {
        return \sprintf('forecast/hourly/%.2f/%.2f', $position->latitude, $position->longitude);
    }
}
