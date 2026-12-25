<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The calculated figures of one project. Units: days; fractions (0.125 is 12.5 %); cents.
 * The status floor is what these figures alone impose; the thresholds are applied by ProjectStatusCalculator.
 */
final readonly class ProjectIndicators
{
    public function __construct(
        public string $projectId,
        public Ratio $consumedDays,
        public ?Ratio $remainingDays,
        public Indicator $landing,
        public Indicator $drift,
        public Indicator $progress,
        public Indicator $producedRevenue,
        public Indicator $soldMargin,
        public Indicator $completionMargin,
        public Indicator $lostMargin,
        public int $invoicedCents,
        /** The sold days as a divisor: not computable when absent, zero or negative (docs/02). */
        public Indicator $sold,
        /** What the margins are made of, for the calculation shown to the project manager (US-006). */
        public MarginTerms $marginTerms,
    ) {}

    /** @return list<Reason> each reason once, in order of first appearance */
    public function reasons(): array
    {
        $reasons = [];
        foreach ($this->all() as $indicator) {
            $reason = $indicator->reason();
            if (null !== $reason && !in_array($reason, $reasons, true)) {
                $reasons[] = $reason;
            }
        }

        return $reasons;
    }

    /** Orange as soon as one indicator is missing data the project manager must supply (docs/02, edge cases). */
    public function minimumStatus(): Status
    {
        foreach ($this->reasons() as $reason) {
            if ($reason->requestsCorrection()) {
                return Status::Orange;
            }
        }

        return Status::Green;
    }

    /** @return list<Indicator> */
    private function all(): array
    {
        return [$this->landing, $this->drift, $this->progress, $this->producedRevenue, $this->soldMargin, $this->completionMargin, $this->lostMargin];
    }
}
