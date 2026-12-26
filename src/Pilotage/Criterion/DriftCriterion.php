<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\StatusFacts;
use App\Pilotage\Threshold;

/**
 * Drift of the landing against the sold days. A drift below zero is good news and stays green:
 * it is the meaning of the figure that decides, never its sign (docs/04).
 */
final readonly class DriftCriterion implements Criterion
{
    public function __construct(private Threshold $threshold) {}

    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        $drift = $indicators->drift;
        $missing = CriterionResult::missing(CriterionKey::Drift, $drift);
        if (null !== $missing) {
            return $missing;
        }
        \assert($drift instanceof Computed);
        $percent = $drift->value->percent();
        $status = $this->threshold->statusOf($percent);

        return CriterionResult::evaluated(CriterionKey::Drift, $status, $percent, $this->threshold->limitOf($status));
    }
}
