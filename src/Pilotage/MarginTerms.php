<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The terms the two margins are built from, in cents, so the screen can show where a margin comes
 * from without calculating anything (US-006). The margins themselves divide these amounts by the
 * contract: each formula of docs/02 is written once, here and in ProjectCalculator.
 */
final readonly class MarginTerms
{
    public function __construct(
        public Indicator $contract,
        /** Cost of the days already worked, each at the daily cost of its profile. */
        public Ratio $consumedCost,
        /** Remaining days at the project's average daily cost. */
        public Indicator $remainingCost,
        /** Sold days at the project's average daily cost. */
        public Indicator $soldCost,
        /** Contract minus the cost of the sold days. */
        public Indicator $soldAmount,
        /** Contract minus the cost worked and the cost left. */
        public Indicator $completionAmount,
    ) {}
}
