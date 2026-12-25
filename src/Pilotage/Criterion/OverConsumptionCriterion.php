<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Status;
use App\Pilotage\StatusFacts;

/**
 * Days consumed beyond the days sold: red at once, even when nothing remains to do (docs/02).
 * There is no orange step and none is invented for symmetry with the other criteria, so this
 * criterion takes no threshold: the limit is the sold days themselves.
 */
final readonly class OverConsumptionCriterion implements Criterion
{
    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        $sold = $indicators->sold;
        $missing = CriterionResult::missing(CriterionKey::OverConsumption, $sold);
        if (null !== $missing) {
            return $missing;
        }
        \assert($sold instanceof Computed);
        $status = $indicators->consumedDays->compareTo($sold->value) > 0 ? Status::Red : Status::Green;

        return CriterionResult::evaluated(CriterionKey::OverConsumption, $status, $indicators->consumedDays, $sold->value);
    }
}
