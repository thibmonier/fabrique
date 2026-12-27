<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The staffing chart of the project sheet, ready to draw (US-036): bars placed in pixels, the words,
 * and the table of the same figures. The template does no arithmetic.
 *
 * @phpstan-type Tick array{value: int, y: float}
 * @phpstan-type Bar array{date: string, label: string, x: float, firmY: float, firmHeight: float, provisionalY: float, provisionalHeight: float, needY: ?float, title: string}
 * @phpstan-type Row array{date: string, label: string, firm: string, provisional: string, need: string, uncovered: string}
 */
final readonly class StaffingChart
{
    /**
     * @param list<Tick> $yTicks
     * @param list<Bar>  $bars
     * @param list<Row>  $rows
     */
    public function __construct(
        public string $title,
        public string $summary,
        public float $left,
        public float $right,
        public array $yTicks,
        public float $barWidth,
        public array $bars,
        public array $rows,
    ) {}
}
