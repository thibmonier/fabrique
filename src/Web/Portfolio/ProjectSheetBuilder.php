<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Masking\MaskedTotal;
use App\Pilotage\BilledShare;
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
                $this->landing($indicators, $sold, $health->status->result(CriterionKey::Drift)->status),
                $this->margins->build($health, $consumedCost)[1],
                $this->invoiced($indicators),
                $this->progress($indicators),
            ],
            // The sold margin keeps its own calculation, opened from the completion margin's card.
            [$this->margins->build($health, $consumedCost)[0]],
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

    /** "122 880 € / 60 % du contrat de 204 800 €" — the validated mockup's own card. */
    private function invoiced(ProjectIndicators $indicators): SheetFigure
    {
        $invoiced = Ratio::fromInt($indicators->invoicedCents);
        $contract = $indicators->marginTerms->contract;
        $share = BilledShare::of($indicators->invoicedCents, $contract);
        if (!$share instanceof Computed || !$contract instanceof Computed) {
            return new SheetFigure('facture', 'Facturé', NumberFormat::euros($invoiced), 'Aucun montant de contrat : la part ne se calcule pas');
        }

        return new SheetFigure(
            'facture',
            'Facturé',
            NumberFormat::euros($invoiced),
            NumberFormat::percent($share->value->percent()) . ' du contrat de ' . NumberFormat::euros($contract->value),
        );
    }

    /** Consumed over landing (docs/02): not computable whenever the landing is not. */
    private function progress(ProjectIndicators $indicators): SheetFigure
    {
        $progress = $indicators->progress;
        if (!$progress instanceof Computed) {
            return new SheetFigure('avancement', 'Avancement', null, $progress->reason()?->message() ?? '');
        }

        return new SheetFigure('avancement', 'Avancement', NumberFormat::percent($progress->value->percent()), 'Consommé rapporté à l\'atterrissage');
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
