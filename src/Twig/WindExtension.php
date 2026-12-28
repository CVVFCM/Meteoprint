<?php

declare(strict_types=1);

namespace App\Twig;

use App\Weather\Wind;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Wind helpers for templates: compass point from degrees, barb composition from knots.
 */
final class WindExtension extends AbstractExtension
{
    /**
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('cardinal', Wind::cardinal(...)),
            new TwigFilter('wind_barbs', Wind::barbs(...)),
        ];
    }
}
