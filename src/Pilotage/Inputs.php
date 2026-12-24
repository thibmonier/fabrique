<?php

declare(strict_types=1);

namespace App\Pilotage;

/** The quantities every formula of ProjectCalculator starts from, each already an Indicator when it can be absent. */
final readonly class Inputs
{
    private function __construct(
        public Ratio $consumed,
        public Ratio $consumedCost,
        public Indicator $remaining,
        public Indicator $landing,
        public Indicator $sold,
        public Indicator $contract,
        public Indicator $cost,
    ) {}

    public static function from(ProjectFacts $facts): self
    {
        $consumed = self::sum(array_map(static fn(ConsumedLine $l): Ratio => $l->days, $facts->consumed));
        $cost = self::sum(array_map(static fn(ConsumedLine $l): Ratio => $l->days->mul(Ratio::fromInt($l->dailyCostCents)), $facts->consumed));
        $remaining = null === $facts->remainingDays ? new NotComputable(Reason::RemainingMissing) : new Computed($facts->remainingDays);

        return new self(
            $consumed,
            $cost,
            $remaining,
            $remaining instanceof Computed ? new Computed($consumed->add($remaining->value)) : $remaining,
            // Zero, negative or absent sold days cannot be a divisor: the formulas that use them stop here.
            null !== $facts->soldDays && $facts->soldDays->isPositive() ? new Computed($facts->soldDays) : new NotComputable(Reason::SoldDaysMissing),
            $facts->contractCents > 0 ? new Computed(Ratio::fromInt($facts->contractCents)) : new NotComputable(Reason::ContractAmountMissing),
            $consumed->isPositive() ? new Computed($cost->div($consumed)) : new NotComputable(Reason::CostBasisMissing),
        );
    }

    /** @param list<Ratio> $terms */
    private static function sum(array $terms): Ratio
    {
        return array_reduce($terms, static fn(Ratio $sum, Ratio $term): Ratio => $sum->add($term), Ratio::fromInt(0));
    }
}
