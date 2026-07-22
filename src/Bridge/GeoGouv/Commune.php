<?php

declare(strict_types=1);

namespace App\Bridge\GeoGouv;

/**
 * A French commune as returned by the geo.api.gouv.fr "Découpage administratif" API.
 */
final readonly class Commune
{
    public function __construct(
        public string $inseeCode,
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $postcode,
        public int $population,
        public ?string $departmentCode = null,
    ) {
    }
}
