<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

/** French display of the figures (docs/02: one decimal for percentages). It rounds for display and calculates nothing. */
final class NumberFormat
{
    private const GROUP_SEPARATOR = "\u{202F}";
    private const MINUS = "\u{2212}";

    /** Days without trailing zeros: "214", "0,5", "1 234,25". */
    public static function days(Ratio $days): string
    {
        $decimal = $days->toDecimal(2);
        $sign = str_starts_with($decimal, '-') ? self::MINUS : '';
        [$whole, $fraction] = explode('.', ltrim($decimal, '-')) + [1 => ''];
        $fraction = rtrim($fraction, '0');

        return $sign . self::group($whole) . ('' === $fraction ? '' : ',' . $fraction);
    }

    /** @param Ratio $percent a value already in percent: 12.5 for 12.5 % */
    public static function signedPercent(Ratio $percent): string
    {
        $decimal = $percent->toDecimal(1);
        $sign = match (true) {
            str_starts_with($decimal, '-') => self::MINUS,
            $percent->isPositive() && '0.0' !== $decimal => '+',
            default => '',
        };

        return $sign . str_replace('.', ',', ltrim($decimal, '-')) . ' %';
    }

    private static function group(string $digits): string
    {
        return preg_replace('/\B(?=(\d{3})+(?!\d))/', self::GROUP_SEPARATOR, $digits) ?? $digits;
    }
}
