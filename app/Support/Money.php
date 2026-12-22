<?php

namespace App\Support;

/**
 * Money is calculated in whole paise (integers) because decimals such as
 * 0.1 + 0.2 are not exact in PHP floats. It is stored as DECIMAL rupees.
 */
class Money
{
    public static function toPaise(string|int|float $rupees): int
    {
        return (int) round((float) $rupees * 100);
    }

    public static function toRupees(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }

    /** Tax on an amount, rounded to the nearest paisa. */
    public static function tax(int $paise, string|float $percentage): int
    {
        return (int) round($paise * (float) $percentage / 100);
    }
}
