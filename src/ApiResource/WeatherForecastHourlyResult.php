<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\McpTool;
use App\State\WeatherForecastHourlyProcessor;

/**
 * Result of the `weather_forecast_hourly` MCP tool. No HTTP operations: this resource
 * exists only as an MCP tool served at /mcp.
 */
#[ApiResource(
    operations: [],
    mcp: [
        'weather_forecast_hourly' => new McpTool(
            name: 'weather_forecast_hourly',
            description: 'Hour-by-hour weather forecast for today at a given latitude/longitude '
                .'(France, Belgium, Luxembourg — Météo-France AROME model), one slot per hour '
                .'from 06:00 to 20:00 Europe/Paris. Temperatures in °C, wind speeds and gusts '
                .'in knots, wind direction in degrees (bearing the wind blows from).',
            input: WeatherForecastHourlyQuery::class,
            processor: WeatherForecastHourlyProcessor::class,
            validate: true,
        ),
    ],
)]
final class WeatherForecastHourlyResult
{
    public function __construct(
        /** Latitude rounded to 2 decimals (forecast grid key). */
        public float $latitude,
        /** Longitude rounded to 2 decimals (forecast grid key). */
        public float $longitude,
        /** Day in Y-m-d format (Europe/Paris). */
        public string $date,
        /** @var list<WeatherForecastHourlySlot> Hours in ascending order, 6 through 20. */
        public array $slots = [],
    ) {
    }
}
