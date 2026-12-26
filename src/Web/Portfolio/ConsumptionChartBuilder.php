<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\ConsumptionCurve;
use App\Pilotage\ConsumptionPoint;
use App\Pilotage\ConsumptionSeries;
use App\Pilotage\Ratio;
use App\Projet\Repository\ProjectSummary;
use App\Shared\ReferenceDate;

/**
 * Lays the consumption curve of Pilotage out as the SVG of `fiche-projet.html` (validated 24/12/2026):
 * the title is a finding worded from the calculation, never a frozen text (docs/04). It places and
 * words; every number is Pilotage's.
 *
 * shortcut: the curve stops on the reference date. The mockup projects the consumed curve to the
 * landing at an end date that no data holds; drawing it would invent a date. Open question of US-036:
 * decide with the Product Owner, then add the dotted projection here.
 */
final readonly class ConsumptionChartBuilder
{
    private const MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const MAX_DATE_LABELS = 6;
    private const LABEL_GAP = 20.0;
    // The plot of fiche-projet.html: viewBox 760 x 300, the legend takes the right-hand 180 px.
    private const LEFT = 44.0;
    private const RIGHT = 580.0;
    private const TOP = 18.0;
    private const BOTTOM = 258.0;

    public function __construct(
        private ConsumptionSeriesRepository $rows,
        private ReferenceDate $referenceDate,
        private ConsumptionSeries $series = new ConsumptionSeries(),
    ) {}

    /** @return ?ConsumptionChart null when no week is consumed: the sheet then says what will make the chart appear */
    public function forProject(ProjectSummary $project): ?ConsumptionChart
    {
        $days = $project->joursVendus;
        $sold = null === $days || $days <= 0 ? null : Ratio::fromDecimal(sprintf('%.2F', $days));
        $curve = $this->series->build($this->rows->weeks($project->id), $this->rows->remaining($project->id), $sold, $this->referenceDate->value);

        return null === $curve ? null : $this->chart($curve);
    }

    private function chart(ConsumptionCurve $curve): ConsumptionChart
    {
        $geometry = new ChartGeometry(self::TOP, self::BOTTOM, self::LEFT, self::RIGHT);
        $ticks = ChartGeometry::ticks($this->largest($curve));
        $max = $ticks[array_key_last($ticks)];
        $first = $curve->points[0]->date->getTimestamp();
        $span = max(1, $curve->last()->date->getTimestamp() - $first);
        $xs = array_map(static fn(ConsumptionPoint $p): float => $geometry->x(($p->date->getTimestamp() - $first) / $span), $curve->points);
        $consumed = $this->line($xs, $geometry, $max, array_map(static fn(ConsumptionPoint $p): Ratio => $p->consumed, $curve->points));
        $landing = $this->line($xs, $geometry, $max, array_map(static fn(ConsumptionPoint $p): ?Ratio => $p->landing, $curve->points));
        $consumedEnd = array_last($consumed) ?? throw new \LogicException('Un graphique de consommation porte au moins un point.');
        $landingEnd = array_last($landing);
        $soldY = null === $curve->sold ? null : $geometry->y($curve->sold, $max);

        return new ConsumptionChart(
            $this->title($curve),
            'En jours cumulés · consommé, vendu et atterrissage à chaque date',
            $this->summary($curve),
            self::LEFT,
            self::RIGHT,
            self::TOP,
            self::BOTTOM,
            array_map(static fn(int $tick): array => ['value' => $tick, 'y' => $geometry->y(Ratio::fromInt($tick), $max)], $ticks),
            $this->dateLabels($curve, $xs),
            ChartGeometry::path($consumed),
            [] === $landing ? null : ChartGeometry::path($landing),
            $soldY,
            $curve->last()->date->format('Y-m-d'),
            $xs[array_key_last($xs)],
            $this->endLabels($curve, $consumedEnd, $landingEnd, $soldY),
            $this->hotspots($curve, $xs),
            array_map(fn(ConsumptionPoint $p): array => [
                'date' => $p->date->format('Y-m-d'),
                'label' => ChartGeometry::shortDate($p->date),
                'consumed' => NumberFormat::days($p->consumed),
                'landing' => null === $p->landing ? '—' : NumberFormat::days($p->landing),
            ], $curve->points),
            $consumedEnd,
            $landingEnd,
        );
    }

    /** The largest value drawn, so one vertical scale holds the consumed, the landing and the sold days. */
    private function largest(ConsumptionCurve $curve): Ratio
    {
        $largest = $curve->sold ?? Ratio::fromInt(0);
        foreach ($curve->points as $point) {
            foreach ([$point->consumed, $point->landing] as $value) {
                $largest = null !== $value && $value->compareTo($largest) > 0 ? $value : $largest;
            }
        }

        return $largest;
    }

    /**
     * @param list<float>   $xs
     * @param list<?Ratio>  $values one per point, null where the series has no value
     *
     * @return list<array{0: float, 1: float}> the vertices where the series has a value
     */
    private function line(array $xs, ChartGeometry $geometry, int $max, array $values): array
    {
        $vertices = [];
        foreach ($values as $i => $days) {
            if (null !== $days) {
                $vertices[] = [$xs[$i], $geometry->y($days, $max)];
            }
        }

        return $vertices;
    }

    /**
     * @param list<float> $xs
     *
     * @return list<array{text: string, x: float}>
     */
    private function dateLabels(ConsumptionCurve $curve, array $xs): array
    {
        $step = (int) ceil(count($curve->points) / self::MAX_DATE_LABELS);
        $labels = [];
        foreach ($curve->points as $i => $point) {
            if (0 === $i % $step) {
                $labels[] = ['text' => ChartGeometry::shortDate($point->date), 'x' => $xs[$i]];
            }
        }

        return $labels;
    }

    /**
     * @param list<float> $xs
     *
     * @return list<array{x: float, width: float, title: string}>
     */
    private function hotspots(ConsumptionCurve $curve, array $xs): array
    {
        $width = (self::RIGHT - self::LEFT) / max(1, count($xs) - 1);

        return array_map(static fn(ConsumptionPoint $p, float $x): array => [
            'x' => $x - $width / 2,
            'width' => $width,
            'title' => ChartGeometry::shortDate($p->date) . ' : ' . NumberFormat::days($p->consumed) . ' jours consommés'
                . (null === $p->landing ? '' : ', atterrissage à ' . NumberFormat::days($p->landing) . ' jours'),
        ], $curve->points, $xs);
    }

    /**
     * Direct labels at the end of each series, pushed apart so two close values do not overprint.
     *
     * @param array{0: float, 1: float}  $consumedEnd
     * @param ?array{0: float, 1: float} $landingEnd
     *
     * @return list<array{text: string, y: float, series: string}>
     */
    private function endLabels(ConsumptionCurve $curve, array $consumedEnd, ?array $landingEnd, ?float $soldY): array
    {
        $labels = [['text' => NumberFormat::days($curve->last()->consumed) . ' j consommés', 'y' => $consumedEnd[1], 'series' => 'consomme']];
        if (null !== $curve->last()->landing && null !== $landingEnd) {
            $labels[] = ['text' => NumberFormat::days($curve->last()->landing) . ' j à terminaison', 'y' => $landingEnd[1], 'series' => 'atterrissage'];
        }
        if (null !== $curve->sold && null !== $soldY) {
            $labels[] = ['text' => NumberFormat::days($curve->sold) . ' j vendus', 'y' => $soldY, 'series' => 'vendu'];
        }
        usort($labels, static fn(array $a, array $b): int => $a['y'] <=> $b['y']);
        $previous = null;
        foreach ($labels as &$label) {
            $label['y'] = null === $previous ? $label['y'] : max($label['y'], $previous + self::LABEL_GAP);
            $previous = $label['y'];
        }

        return $labels;
    }

    /** The finding the title and the screen reader state, worded from what Pilotage calculated. */
    private function title(ConsumptionCurve $curve): string
    {
        $since = $curve->landingExceededSoldSince();
        $last = $curve->last();
        if (null !== $since) {
            return 'L’atterrissage dépasse le vendu depuis ' . self::MONTHS[(int) $since->format('n') - 1] . ($since > $last->date->modify('-1 year') ? '' : ' ' . $since->format('Y'));
        }
        if (null === $curve->sold || null === $last->landing) {
            return 'Le consommé atteint ' . NumberFormat::days($last->consumed) . ' jours';
        }

        return 'L’atterrissage reste dans le vendu : ' . NumberFormat::days($last->landing) . ' jours pour ' . NumberFormat::days($curve->sold) . ' vendus';
    }

    private function summary(ConsumptionCurve $curve): string
    {
        $last = $curve->last();
        $text = $this->title($curve) . '. Le consommé atteint ' . NumberFormat::days($last->consumed) . ' jours';
        $text .= null === $last->landing ? '' : ' et l’atterrissage ' . NumberFormat::days($last->landing) . ' jours';
        $text .= null === $curve->sold ? '' : ' pour ' . NumberFormat::days($curve->sold) . ' vendus';

        return $text . '.';
    }
}
