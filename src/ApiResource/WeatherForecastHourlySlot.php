<?php

declare(strict_types=1);

namespace App\ApiResource;

/**
 * One hour of the `weather_forecast_hourly` MCP tool result.
 */
final class WeatherForecastHourlySlot
{
    public function __construct(
        /** Hour of day (Europe/Paris), 6 through 20. */
        public int $hour,
        /** WMO weather code. */
        public int $weatherCode,
        /** Human-readable weather condition (French). */
        public string $condition,
        /** Air temperature in °C. */
        public float $temperature,
        /** Mean wind speed in knots. */
        public float $windSpeed,
        /** Wind gusts in knots. */
        public float $windGust,
        /** Direction the wind blows FROM, in degrees. */
        public int $windDirection,
    ) {
    }
}
