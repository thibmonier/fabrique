<?php

declare(strict_types=1);

namespace App\Pilotage;

use App\Pilotage\Criterion\Criterion;
use App\Pilotage\Criterion\DriftCriterion;
use App\Pilotage\Criterion\MarginGapCriterion;
use App\Pilotage\Criterion\MissingWeeklyReportCriterion;
use App\Pilotage\Criterion\OverConsumptionCriterion;
use App\Pilotage\Criterion\StaleRemainingWorkCriterion;
use App\Pilotage\Criterion\UnbilledMilestoneCriterion;

/**
 * The only place where the status of a project is decided (docs/02, "Statut d'un projet"): the
 * most severe of the criteria that count for the health, never below what the missing data alone
 * impose (ProjectIndicators::minimumStatus). A manager's input is not a parameter here: it can
 * worsen a status elsewhere, it cannot improve the one the thresholds give.
 */
final readonly class ProjectStatusCalculator
{
    /** @var list<Criterion> */
    private array $criteria;

    public function __construct(StatusThresholds $thresholds)
    {
        $this->criteria = [
            new DriftCriterion($thresholds->drift),
            new MarginGapCriterion($thresholds->marginGap),
            new UnbilledMilestoneCriterion($thresholds->unbilledMilestone),
            new StaleRemainingWorkCriterion($thresholds->staleRemaining),
            new OverConsumptionCriterion(),
            new MissingWeeklyReportCriterion($thresholds->weeklyReport),
        ];
    }

    public function calculate(ProjectIndicators $indicators, StatusFacts $facts): ProjectStatus
    {
        $results = array_map(static fn(Criterion $c): CriterionResult => $c->evaluate($indicators, $facts), $this->criteria);
        $status = $indicators->minimumStatus();
        foreach ($results as $result) {
            if ($result->key->affectsHealth() && null !== $result->status && $result->status->severity() > $status->severity()) {
                $status = $result->status;
            }
        }

        return new ProjectStatus($indicators->projectId, $status, $results);
    }
}
