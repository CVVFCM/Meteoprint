<?php

declare(strict_types=1);

namespace App\Bridge\OpenMeteo\Message;

use App\ValueObject\Geo;

/**
 * Request to fetch and persist the hour-by-hour forecast for one location and one day.
 */
final readonly class FetchHourlyForecast
{
    public function __construct(
        public Geo $position,
        public \DateTimeImmutable $day,
    ) {
    }
}
