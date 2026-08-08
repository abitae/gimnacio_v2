<?php

namespace App\Domains\Shared\Support;

final class Money
{
    /**
     * Redondea a 2 decimales con half-up (PEN).
     */
    public static function round(float|int|string $amount): string
    {
        return number_format(round((float) $amount, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }

    public static function toCents(float|int|string $amount): int
    {
        return (int) round((float) self::round($amount) * 100, 0, PHP_ROUND_HALF_UP);
    }

    public static function fromCents(int $cents): string
    {
        return self::round($cents / 100);
    }

    public static function add(float|int|string ...$amounts): string
    {
        $total = 0.0;

        foreach ($amounts as $amount) {
            $total += (float) self::round($amount);
        }

        return self::round($total);
    }

    public static function subtract(float|int|string $minuend, float|int|string $subtrahend): string
    {
        return self::round((float) self::round($minuend) - (float) self::round($subtrahend));
    }
}
