<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The consumption chart of the project sheet, ready to draw: pixel positions, words and the table of
 * the same figures. The template does no arithmetic (US-036).
 *
 * @phpstan-type Tick array{value: int, y: float}
 * @phpstan-type Label array{text: string, x: float}
 * @phpstan-type EndLabel array{text: string, y: float, series: string}
 * @phpstan-type Hotspot array{x: float, width: float, title: string}
 * @phpstan-type Row array{date: string, label: string, consumed: string, landing: string}
 */
final readonly class ConsumptionChart
{
    /**
     * @param list<Tick>      $yTicks
     * @param list<Label>     $dateLabels
     * @param list<EndLabel>  $endLabels
     * @param list<Hotspot>   $hotspots
     * @param list<Row>       $rows
     * @param ?array{0: float, 1: float} $consumedEnd
     * @param ?array{0: float, 1: float} $landingEnd
     */
    public function __construct(
        public string $title,
        public string $subtitle,
        public string $summary,
        public float $left,
        public float $right,
        public float $top,
        public float $bottom,
        public array $yTicks,
        public array $dateLabels,
        public string $consumedPath,
        public ?string $landingPath,
        public ?float $soldY,
        public string $todayDate,
        public float $todayX,
        public array $endLabels,
        public array $hotspots,
        public array $rows,
        public ?array $consumedEnd,
        public ?array $landingEnd,
    ) {}
}
