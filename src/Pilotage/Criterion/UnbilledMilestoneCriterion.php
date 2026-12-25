<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\StatusFacts;
use App\Pilotage\Threshold;

/**
 * Days of delay of the oldest milestone due and not invoiced. A project with no such milestone
 * triggers nothing: there is nothing late, and nothing missing either.
 */
final readonly class UnbilledMilestoneCriterion implements Criterion
{
    public function __construct(private Threshold $threshold) {}

    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        $late = array_map($facts->daysSince(...), $facts->unbilledDueDates);
        $days = Ratio::fromInt(max([0, ...$late]));
        $status = $this->threshold->statusOf($days);

        return CriterionResult::evaluated(CriterionKey::UnbilledMilestone, $status, $days, $this->threshold->limitOf($status));
    }
}
