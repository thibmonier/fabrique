<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

/**
 * Lays the staffing weeks out as the SVG of `fiche-projet.html` (validated 24/12/2026): stacked bars
 * for the firm and provisional days, a line for the need. Absences are not drawn, with or without
 * their reason (NFR-007). It places and words; every figure is Pilotage's.
 */
final readonly class StaffingChartBuilder
{
    // The plot of fiche-projet.html: viewBox 520 x 250, one slot of 60 px per week, bars of 34 px.
    private const LEFT = 30.0;
    private const RIGHT = 520.0;
    private const TOP = 41.0;
    private const BOTTOM = 212.0;
    private const FIRST_SLOT = 44.0;
    private const SLOT = 60.0;
    private const BAR = 34.0;
    private const STACK_GAP = 2.0;

    public function __construct(private StaffingSeries $series) {}

    /** @return ?StaffingChart null when the project has neither a need nor an assignment on these weeks */
    public function forProject(string $projectId): ?StaffingChart
    {
        $weeks = $this->series->forProject($projectId);
        $largest = $this->largest($weeks);
        if ($largest->isZero()) {
            return null;
        }
        $ticks = ChartGeometry::ticks($largest);
        $max = $ticks[array_key_last($ticks)];
        $geometry = new ChartGeometry(self::TOP, self::BOTTOM, self::LEFT, self::RIGHT);
        $uncovered = array_reduce($weeks, static fn(Ratio $sum, StaffingWeek $w): Ratio => $sum->add($w->uncovered), Ratio::fromInt(0));

        return new StaffingChart(
            $this->title($uncovered, count($weeks)),
            $this->summary($weeks, $uncovered),
            self::LEFT,
            self::RIGHT,
            array_map(static fn(int $tick): array => ['value' => $tick, 'y' => $geometry->y(Ratio::fromInt($tick), $max)], $ticks),
            self::BAR,
            array_map(fn(StaffingWeek $w, int $i): array => $this->bar($w, $i, $geometry, $max), $weeks, array_keys($weeks)),
            array_map(static fn(StaffingWeek $w): array => [
                'date' => $w->week->format('Y-m-d'),
                'label' => self::weekLabel($w),
                'firm' => NumberFormat::days($w->firm),
                'provisional' => NumberFormat::days($w->provisional),
                'need' => NumberFormat::days($w->needed),
                'uncovered' => NumberFormat::days($w->uncovered),
            ], $weeks),
        );
    }

    /**
     * @return array{date: string, label: string, x: float, firmY: float, firmHeight: float, provisionalY: float, provisionalHeight: float, needY: ?float, title: string}
     */
    private function bar(StaffingWeek $week, int $index, ChartGeometry $geometry, int $max): array
    {
        $firmY = $geometry->y($week->firm, $max);
        $provisionalHeight = $geometry->y(Ratio::fromInt(0), $max) - $geometry->y($week->provisional, $max);
        $label = self::weekLabel($week);

        return [
            'date' => $week->week->format('Y-m-d'),
            'label' => $label,
            'x' => self::FIRST_SLOT + $index * self::SLOT,
            'firmY' => $firmY,
            'firmHeight' => self::BOTTOM - $firmY,
            'provisionalY' => $firmY - self::STACK_GAP - $provisionalHeight,
            'provisionalHeight' => $provisionalHeight,
            'needY' => $week->needed->isZero() ? null : $geometry->y($week->needed, $max),
            'title' => sprintf('%s : %s j fermes, %s j provisoires, besoin de %s j', $label, NumberFormat::days($week->firm), NumberFormat::days($week->provisional), NumberFormat::days($week->needed)),
        ];
    }

    /** "S3": the ISO week, with no padding zero (format validated 24/12/2026). */
    private static function weekLabel(StaffingWeek $week): string
    {
        return 'S' . (int) $week->week->format('W');
    }

    /** @param list<StaffingWeek> $weeks */
    private function largest(array $weeks): Ratio
    {
        $largest = Ratio::fromInt(0);
        foreach ($weeks as $week) {
            foreach ([$week->firm->add($week->provisional), $week->needed] as $value) {
                $largest = $value->compareTo($largest) > 0 ? $value : $largest;
            }
        }

        return $largest;
    }

    private function title(Ratio $uncovered, int $weeks): string
    {
        if ($uncovered->isZero()) {
            return sprintf('Le besoin est couvert sur %d semaines', $weeks);
        }

        return sprintf('Il manque %s %s de staffing sur %d semaines', NumberFormat::days($uncovered), $uncovered->compareTo(Ratio::fromInt(1)) <= 0 ? 'jour' : 'jours', $weeks);
    }

    /** @param list<StaffingWeek> $weeks */
    private function summary(array $weeks, Ratio $uncovered): string
    {
        $short = count(array_filter($weeks, static fn(StaffingWeek $w): bool => !$w->uncovered->isZero()));

        return $this->title($uncovered, count($weeks)) . (0 === $short ? '.' : sprintf('. Le staffing prévu reste sous le besoin sur %d semaines.', $short));
    }
}
