<?php

namespace App\Services\Billing;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Exact decimal money sums. Amounts are strings with two decimals, never floats.
 */
class Money
{
    public static function of(string|int|null $amount): BigDecimal
    {
        return BigDecimal::of($amount === null || $amount === '' ? '0' : $amount)->toScale(2, RoundingMode::HalfUp);
    }

    /** Turns a database sum of whole minor units (poisha) into an amount. */
    public static function fromMinor(int|float|string|null $minor): BigDecimal
    {
        return BigDecimal::ofUnscaledValue((int) round((float) $minor), 2);
    }

    /** For display, for example "BDT 12,500.00". */
    public static function format(string|int|BigDecimal|null $amount, string $currency): string
    {
        $value = (string) ($amount instanceof BigDecimal ? $amount->toScale(2, RoundingMode::HalfUp) : self::of($amount));
        $negative = str_starts_with($value, '-');
        [$whole, $decimals] = explode('.', ltrim($value, '-'));

        return $currency.' '.($negative ? '-' : '').strrev(implode(',', str_split(strrev($whole), 3))).'.'.$decimals;
    }
}
