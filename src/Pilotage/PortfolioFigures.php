<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The "Entité" formulas of docs/02 applied to a set of projects: every total is the ratio of the
 * sums, never the mean of the ratios. One project that cannot be calculated makes the total not
 * computable, because a partial sum would understate it; an empty set is not a zero either.
 */
final readonly class PortfolioFigures
{
    private function __construct(
        public Indicator $landing,
        public Indicator $sold,
        public Indicator $drift,
        public Indicator $soldMargin,
        public Indicator $completionMargin,
        public Indicator $contract,
        public int $invoicedCents,
        public Indicator $invoicedShare,
    ) {}

    /** @param list<ProjectIndicators> $projects */
    public static function of(array $projects): self
    {
        $landing = self::sum(array_map(static fn(ProjectIndicators $p): Indicator => $p->landing, $projects), Reason::RemainingMissing);
        $sold = self::sum(array_map(static fn(ProjectIndicators $p): Indicator => $p->sold, $projects), Reason::SoldDaysMissing);
        $contract = self::sum(array_map(static fn(ProjectIndicators $p): Indicator => $p->marginTerms->contract, $projects), Reason::ContractAmountMissing);
        $soldAmount = self::sum(array_map(static fn(ProjectIndicators $p): Indicator => $p->marginTerms->soldAmount, $projects), Reason::ContractAmountMissing);
        $completionAmount = self::sum(array_map(static fn(ProjectIndicators $p): Indicator => $p->marginTerms->completionAmount, $projects), Reason::ContractAmountMissing);
        $invoiced = array_sum(array_map(static fn(ProjectIndicators $p): int => $p->invoicedCents, $projects));
        $landingOverSold = self::divide($landing, $sold, Reason::SoldDaysMissing);

        return new self(
            $landing,
            $sold,
            $landingOverSold instanceof Computed ? new Computed($landingOverSold->value->sub(Ratio::fromInt(1))) : $landingOverSold,
            self::divide($soldAmount, $contract, Reason::ContractAmountMissing),
            self::divide($completionAmount, $contract, Reason::ContractAmountMissing),
            $contract,
            $invoiced,
            self::divide(new Computed(Ratio::fromInt($invoiced)), $contract, Reason::ContractAmountMissing),
        );
    }

    /** @param list<Indicator> $terms */
    private static function sum(array $terms, Reason $whenEmpty): Indicator
    {
        $total = Ratio::fromInt(0);
        foreach ($terms as $term) {
            if (!$term instanceof Computed) {
                return $term;
            }
            $total = $total->add($term->value);
        }

        return [] === $terms ? new NotComputable($whenEmpty) : new Computed($total);
    }

    /** A zero or negative divisor is a missing datum, never a division (docs/02, "Valeurs non calculables"). */
    private static function divide(Indicator $numerator, Indicator $divisor, Reason $whenNotPositive): Indicator
    {
        return match (true) {
            !$numerator instanceof Computed => $numerator,
            !$divisor instanceof Computed => $divisor,
            !$divisor->value->isPositive() => new NotComputable($whenNotPositive),
            default => new Computed($numerator->value->div($divisor->value)),
        };
    }
}
