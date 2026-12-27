<?php

declare(strict_types=1);

namespace App\Tests\Web;

use Symfony\Component\DomCrawler\Crawler;

/**
 * Reads the values a chart draws by measuring the SVG, not by trusting a label: a point's value is
 * recovered from its vertical position and the gridlines the chart itself prints (US-036). A series
 * drawn at the wrong height fails here even when every label is right.
 */
final class ChartReader
{
    /** @return list<array{0: float, 1: float}> the vertices of an "M x y L x y …" path */
    public static function vertices(string $path): array
    {
        preg_match_all('/(-?\d+(?:\.\d+)?)[ ,](-?\d+(?:\.\d+)?)/', $path, $m, PREG_SET_ORDER);

        return array_map(static fn(array $p): array => [(float) $p[1], (float) $p[2]], $m);
    }

    /** The value that sits at height $y, from the two outermost gridlines (`line[data-tick]`). */
    public static function valueAt(Crawler $svg, float $y): float
    {
        $ticks = [];
        foreach ($svg->filter('line[data-tick]') as $line) {
            \assert($line instanceof \DOMElement);
            $ticks[(int) $line->getAttribute('data-tick')] = (float) $line->getAttribute('y1');
        }
        ksort($ticks);
        $low = array_key_first($ticks);
        $high = array_key_last($ticks);
        if (null === $low || $low === $high) {
            throw new \LogicException('Le graphique n’imprime pas deux repères de l’échelle verticale.');
        }

        return $low + ($y - $ticks[$low]) * ($high - $low) / ($ticks[$high] - $ticks[$low]);
    }

    /** The value a bar of height $height drawn from $y stands for. */
    public static function heightValue(Crawler $svg, float $y, float $height): float
    {
        return self::valueAt($svg, $y) - self::valueAt($svg, $y + $height);
    }

    /**
     * @return list<float> the value of every vertex of the series drawn as `[data-series=$name]`
     */
    public static function seriesValues(Crawler $svg, string $name): array
    {
        $path = $svg->filter(sprintf('path[data-series="%s"]', $name));
        if (0 === $path->count()) {
            return [];
        }

        return array_map(static fn(array $v): float => round(self::valueAt($svg, $v[1]), 1), self::vertices((string) $path->attr('d')));
    }

    /** French numbers of the page: no-break and narrow no-break spaces become plain ones, "," a ".". */
    public static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace(["\u{202F}", "\u{00A0}", "\u{2009}"], ' ', $text)));
    }
}
