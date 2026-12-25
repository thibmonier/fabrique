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

    /**
     * A share already in percent, one decimal, unsigned unless negative: "35,9 %", "−31,2 %".
     *
     * @param Ratio $percent 35.9 for 35.9 %
     */
    public static function percent(Ratio $percent): string
    {
        $decimal = $percent->toDecimal(1);

        return (str_starts_with($decimal, '-') ? self::MINUS : '') . str_replace('.', ',', ltrim($decimal, '-')) . ' %';
    }

    /**
     * Whole euros from cents. A deducted term is written with its minus sign, as the subtraction it is.
     *
     * @param Ratio $cents an amount in cents
     */
    public static function euros(Ratio $cents, bool $deducted = false): string
    {
        $decimal = $cents->div(Ratio::fromInt(100))->toDecimal(0);
        $negative = str_starts_with($decimal, '-') !== $deducted;

        return ($negative ? self::MINUS : '') . self::group(ltrim($decimal, '-')) . "\u{00A0}€";
    }

    /**
     * Points of margin lost between two margins, written as the change they are: a loss of 8 points
     * reads "−8,0 points", a gain "+2,0 points".
     *
     * @param Ratio $lost points lost, positive when the second margin is the lower
     */
    public static function pointsGap(Ratio $lost): string
    {
        $decimal = $lost->toDecimal(1);
        $sign = match (true) {
            '0.0' === ltrim($decimal, '-') => '',
            str_starts_with($decimal, '-') => '+',
            default => self::MINUS,
        };

        return $sign . str_replace('.', ',', ltrim($decimal, '-')) . ' points';
    }
}
