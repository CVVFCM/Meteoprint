<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Origin/kind of a saved {@see Spot}.
 */
enum SpotType: string
{
    case FFV_CLUB = 'ffv_club';
    case CITY = 'city';
    case CUSTOM = 'custom';

    public function label(): string
    {
        return 'spot.type.'.$this->value;
    }
}
