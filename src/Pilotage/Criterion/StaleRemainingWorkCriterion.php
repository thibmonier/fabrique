<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\StatusFacts;
use App\Pilotage\Threshold;

/**
 * Weeks since the remaining work was last updated. No entry at all is a hole to fill, reported as
 * such by Reason::RemainingMissing, not an age.
 */
final readonly class StaleRemainingWorkCriterion implements Criterion
{
    private const DAYS_PER_WEEK = 7;

    public function __construct(private Threshold $threshold) {}

    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        if (null === $facts->remainingEnteredOn) {
            return CriterionResult::notEvaluable(CriterionKey::StaleRemainingWork, Reason::RemainingMissing);
        }
        $weeks = Ratio::of(max(0, $facts->daysSince($facts->remainingEnteredOn)), self::DAYS_PER_WEEK);
        $status = $this->threshold->statusOf($weeks);

        return CriterionResult::evaluated(CriterionKey::StaleRemainingWork, $status, $weeks, $this->threshold->limitOf($status));
    }
}
