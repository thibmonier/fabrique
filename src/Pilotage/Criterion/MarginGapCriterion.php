<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\StatusFacts;
use App\Pilotage\Threshold;

/** Points of margin lost between the margin sold and the margin at completion. */
final readonly class MarginGapCriterion implements Criterion
{
    public function __construct(private Threshold $threshold) {}

    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        [$sold, $completion] = [$indicators->soldMargin, $indicators->completionMargin];
        $missing = CriterionResult::missing(CriterionKey::MarginGap, $sold, $completion);
        if (null !== $missing) {
            return $missing;
        }
        \assert($sold instanceof Computed && $completion instanceof Computed);
        $points = $sold->value->sub($completion->value)->percent();
        $status = $this->threshold->statusOf($points);

        return CriterionResult::evaluated(CriterionKey::MarginGap, $status, $points, $this->threshold->limitOf($status));
    }
}
