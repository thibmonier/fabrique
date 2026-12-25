<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Masking\MaskedTotal;
use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;
use App\Projet\Repository\ProjectSummary;

/**
 * Lays out the indicators of ProjectIndicatorsService for the project sheet (US-010). It formats and
 * chooses wording; every number comes from Pilotage.
 */
final class ProjectSheetBuilder
{
    public function __construct(private StatusPresenter $statuses = new StatusPresenter(), private MarginFigures $margins = new MarginFigures()) {}

    public function build(ProjectSummary $project, ProjectHealth $health, MaskedTotal $consumedCost, ?\DateTimeImmutable $lastImportAt, \DateTimeImmutable $referenceDate): ProjectSheet
    {
        $indicators = $health->indicators;
        $sold = $this->soldDays($project);
        $reasons = $this->reasons($indicators, null === $sold);
        $reference = $referenceDate->format('d/m/Y');

        return new ProjectSheet(
            $project,
            [
                $this->sold($sold),
                new SheetFigure('consomme', 'Consommé', NumberFormat::days($indicators->consumedDays) . ' j', 'Temps des semaines commencées avant le ' . $reference),
                $this->remaining($indicators),
                $this->landing($indicators, $sold, $health->status->result(CriterionKey::Drift)->status),
            ],
            $this->margins->build($health, $consumedCost),
            array_map(static fn(Reason $r): SheetNotice => new SheetNotice($r->request() ?? $r->message(), $r->requestsCorrection()), $reasons),
            $this->statuses->present($health),
            $lastImportAt,
            $reference,
        );
    }

    /** Zero, negative or absent sold days are "missing": Pilotage cannot divide by them (docs/02, edge cases). */
    private function soldDays(ProjectSummary $project): ?Ratio
    {
        $days = $project->joursVendus;

        return null === $days || $days <= 0 ? null : Ratio::fromDecimal(sprintf('%.2F', $days));
    }

    private function sold(?Ratio $sold): SheetFigure
    {
        if (null === $sold) {
            return new SheetFigure('vendu', 'Vendu', null, Reason::SoldDaysMissing->message());
        }

        return new SheetFigure('vendu', 'Vendu', NumberFormat::days($sold) . ' j', 'Jours vendus au contrat');
    }

    private function remaining(ProjectIndicators $indicators): SheetFigure
    {
        if (null === $indicators->remainingDays) {
            return new SheetFigure('reste', 'Reste à faire', null, Reason::RemainingMissing->message());
        }

        return new SheetFigure('reste', 'Reste à faire', NumberFormat::days($indicators->remainingDays) . ' j', 'Dernière saisie, tous lots confondus');
    }

    private function landing(ProjectIndicators $indicators, ?Ratio $sold, ?Status $driftStatus): SheetFigure
    {
        $landing = $indicators->landing;
        $remaining = $indicators->remainingDays;
        if (!$landing instanceof Computed || null === $remaining) {
            return new SheetFigure('atterrissage', 'Atterrissage', null, $landing->reason()?->message() ?? '');
        }
        $drift = $indicators->drift;
        $driftPercent = $drift instanceof Computed ? $drift->value->percent() : null;
        $badge = null === $driftPercent ? null : NumberFormat::signedPercent($driftPercent);
        $hint = NumberFormat::days($indicators->consumedDays) . ' consommés + ' . NumberFormat::days($remaining) . ' restants';

        return new SheetFigure('atterrissage', 'Atterrissage', NumberFormat::days($landing->value) . ' j', null === $sold ? $hint : $hint . ', pour ' . NumberFormat::days($sold) . ' vendus', $badge, $driftStatus, 'Dérive par rapport au vendu : ');
    }

    /**
     * The reasons Pilotage reports, plus the sold days when another missing datum hid them from every formula.
     *
     * @return list<Reason>
     */
    private function reasons(ProjectIndicators $indicators, bool $soldMissing): array
    {
        $reasons = $indicators->reasons();
        if ($soldMissing && !in_array(Reason::SoldDaysMissing, $reasons, true)) {
            $reasons[] = Reason::SoldDaysMissing;
        }

        return $reasons;
    }
}
