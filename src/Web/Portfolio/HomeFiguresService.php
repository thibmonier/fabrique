<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\PortfolioFigures;
use App\Pilotage\Ratio;
use App\Shared\ReferenceDate;

/**
 * The four indicators of the home page. The sums and ratios are PortfolioFigures' (docs/02,
 * "Entité"); this class picks the projects the actor may see, asks for the figures and words them.
 * A figure that cannot be calculated shows a dash and its reason, never a zero.
 */
final readonly class HomeFiguresService
{
    public function __construct(
        private ProjectListRepository $projects,
        private WeeklyTimeRepository $time,
        private ReferenceDate $referenceDate,
    ) {}

    public function current(): ?HomeFigures
    {
        // shortcut: the three services of the home screen each ask ProjectListRepository for the whole
        // list, so one page computes it three times. Fine at 12 projects; share one read when the
        // portfolio outgrows that, or when the home screen shows a fourth region (US-023).
        $rows = $this->projects->list(ProjectSort::Drift)->rows;
        if ([] === $rows) {
            return null;
        }
        $figures = PortfolioFigures::of(array_map(static fn(ProjectListRow $r) => $r->health->indicators, $rows));

        return new HomeFigures([
            $this->drift($figures),
            $this->margin($figures),
            $this->invoiced($figures),
            $this->time(array_map(static fn(ProjectListRow $r): string => $r->project->id, $rows)),
        ]);
    }

    private function drift(PortfolioFigures $f): SheetFigure
    {
        $hint = $f->landing instanceof Computed && $f->sold instanceof Computed
            ? sprintf('%s jours à terminaison pour %s vendus', NumberFormat::days($f->landing->value), NumberFormat::days($f->sold->value))
            : $this->missing($f->drift);

        return new SheetFigure('derive', 'Dérive de mes projets', $f->drift instanceof Computed ? NumberFormat::signedPercent($f->drift->value->percent()) : null, $hint);
    }

    private function margin(PortfolioFigures $f): SheetFigure
    {
        $sold = $f->soldMargin instanceof Computed ? $f->soldMargin->value->percent() : null;
        $completion = $f->completionMargin instanceof Computed ? $f->completionMargin->value->percent() : null;
        $hint = null === $sold || null === $completion
            ? $this->missing($f->completionMargin)
            : sprintf('Vendue à %s · écart de %s', NumberFormat::percent($sold), NumberFormat::pointsGap($sold->sub($completion)));

        return new SheetFigure('marge', 'Marge à terminaison', null === $completion ? null : NumberFormat::percent($completion), $hint);
    }

    private function invoiced(PortfolioFigures $f): SheetFigure
    {
        $share = $f->invoicedShare instanceof Computed ? NumberFormat::percent($f->invoicedShare->value->percent()) : null;
        $hint = $f->contract instanceof Computed
            ? sprintf('%s sur %s', NumberFormat::euros(Ratio::fromInt($f->invoicedCents)), NumberFormat::euros($f->contract->value))
            : $this->missing($f->contract);

        return new SheetFigure('facture', 'Facturé sur contrat', $share, $hint);
    }

    /** @param list<string> $projectIds */
    private function time(array $projectIds): SheetFigure
    {
        $monday = $this->referenceDate->value->modify('monday this week')->modify('-7 days');
        $days = NumberFormat::days($this->time->entered($projectIds, $monday));

        // The days expected are not in the dataset (docs/03): the figure is what was entered, and says what it lacks.
        return new SheetFigure('temps', sprintf('Temps saisis, semaine %d', (int) $monday->format('W')), $days . ' j', 'Les jours attendus ne figurent pas dans les données : aucun manque n’est calculé');
    }

    private function missing(Indicator $indicator): string
    {
        return $indicator->reason()?->message() ?? 'Non calculable.';
    }
}
