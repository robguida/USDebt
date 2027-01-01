<?php

declare(strict_types=1);

namespace USDebt\Service;

/**
 * Dollar amounts to the exact cent, for every place that prints cents.
 *
 * Above about $35.18 trillion the steps between floating point values are
 * close to a cent. number_format() and round() on PHP 8.4 and newer can then
 * round a saved total up to the next cent. sprintf() rounds the stored value
 * itself and gives the Treasury's figure. That holds below about $70 trillion;
 * above it the stored value can no longer tell every cent apart.
 */
final class Money
{
    /** Amounts this large are Treasury totals, which are whole cents. */
    private const WHOLE_CENTS_FROM = 1.0e12;

    /** Two decimals, no separators: "40902130961921.10". Never "-0.00". */
    public static function decimal(float $amount): string
    {
        // %F ignores the locale.
        $text = sprintf('%.2F', $amount);
        return $text === '-0.00' ? '0.00' : $text;
    }

    /** Two decimals with thousands separators: "40,902,130,961,921.10". */
    public static function grouped(float $amount): string
    {
        return preg_replace('/\B(?=(\d{3})+\.)/', ',', self::decimal($amount));
    }

    /**
     * $to minus $from. Subtracting two large totals as floats can miss by a
     * cent, so totals are subtracted as whole cents. Smaller amounts (per
     * person, per household) are not whole cents and are subtracted as they are.
     */
    public static function change(float $from, float $to): float
    {
        if (!is_finite($from) || !is_finite($to) || max(abs($from), abs($to)) < self::WHOLE_CENTS_FROM) {
            return $to - $from;
        }
        return (self::cents($to) - self::cents($from)) / 100;
    }

    private static function cents(float $amount): int
    {
        return (int) str_replace('.', '', self::decimal($amount));
    }
}
