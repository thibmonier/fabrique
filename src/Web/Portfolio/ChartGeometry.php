<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

/**
 * Where things go in a chart: the vertical scale, its gridlines, the French date labels and the
 * path of a series. It places values somebody else calculated and calculates none; the floats here
 * are pixels, never days or amounts (docs/02).
 */
final readonly class ChartGeometry
{
    private const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const INTERVALS = 4;

    /** @param float $top the pixel row of the largest value; $bottom the row of zero */
    public function __construct(public float $top, public float $bottom, public float $left, public float $right) {}

    /**
     * The gridlines of one vertical scale starting at zero: about four intervals of 1, 2, 5 or 10 times a power of ten.
     *
     * @return non-empty-list<int> zero first, the scale's maximum last
     */
    public static function ticks(Ratio $largest): array
    {
        $max = max(1.0, $largest->numerator / $largest->denominator);
        $raw = $max / self::INTERVALS;
        $power = 10 ** floor(log10($raw));
        // Whole days only: a gridline at 0.1 would print as 0 and the loop below would never end.
        $step = max(1, (int) (($raw / $power <= 1 ? 1 : ($raw / $power <= 2 ? 2 : ($raw / $power <= 5 ? 5 : 10))) * $power));
        $ticks = [0];
        for ($tick = $step; $tick - $step < $max; $tick += $step) {
            $ticks[] = $tick;
        }

        return $ticks;
    }

    /** The pixel row of a value on a scale that runs from zero to $scaleMax. */
    public function y(Ratio $value, int $scaleMax): float
    {
        return $this->bottom - ($value->numerator / $value->denominator) / $scaleMax * ($this->bottom - $this->top);
    }

    /** The pixel column of a position given as a share of the width: 0 on the left edge, 1 on the right. */
    public function x(float $share): float
    {
        return $this->left + $share * ($this->right - $this->left);
    }

    /**
     * @param list<array{0: float, 1: float}> $points
     */
    public static function path(array $points): string
    {
        return implode(' ', array_map(static fn(array $p, int $i): string => sprintf('%s%s %s', 0 === $i ? 'M' : 'L', self::coordinate($p[0]), self::coordinate($p[1])), $points, array_keys($points)));
    }

    public static function coordinate(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    /** "12 oct.", "1 mars": the short French date of the axes. */
    public static function shortDate(\DateTimeImmutable $date): string
    {
        return $date->format('j') . ' ' . self::MONTHS[(int) $date->format('n') - 1];
    }
}
