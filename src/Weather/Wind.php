<?php

declare(strict_types=1);

namespace App\Weather;

/**
 * Wind display helpers: compass points and meteorological barb composition.
 */
final class Wind
{
    private function __construct()
    {
    }

    /**
     * Compass point (16-wind rose, French marine notation) for a bearing in
     * degrees, e.g. 225.0 → "SO". The bulletin is French: Ouest is O, not W.
     */
    public static function cardinal(float $degrees): string
    {
        $points = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO'];

        $index = (int) round(fmod($degrees, 360.0) / 22.5) % 16;
        if ($index < 0) {
            $index += 16;
        }

        return $points[$index];
    }

    /**
     * Meteorological wind-barb composition: speed rounded to the nearest 5 kn,
     * then decomposed as pennants (50 kn), full feathers (10 kn) and half
     * feathers (5 kn). All zero means calm (drawn as a circle, per notation).
     *
     * @return array{pennants: int, fulls: int, halfs: int}
     */
    public static function barbs(float $knots): array
    {
        $rounded = (int) (round($knots / 5) * 5);

        $pennants = intdiv($rounded, 50);
        $rest = $rounded % 50;
        $fulls = intdiv($rest, 10);
        $halfs = intdiv($rest % 10, 5);

        return ['pennants' => $pennants, 'fulls' => $fulls, 'halfs' => $halfs];
    }
}
