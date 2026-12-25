<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * Every threshold of the project status, in one structure the caller hands to Pilotage: this
 * module never reads the container nor the configuration (CT-03). The values come from
 * config/packages/pilotage.yaml; the consumed-above-sold criterion has none, it is immediate.
 */
final readonly class StatusThresholds
{
    public function __construct(
        public Threshold $drift,
        public Threshold $marginGap,
        public Threshold $unbilledMilestone,
        public Threshold $staleRemaining,
        public Threshold $weeklyReport,
    ) {}

    /**
     * @param array<array-key, mixed> $values for each criterion key, its "orange" and "rouge" limits as integers
     *
     * @throws \InvalidArgumentException when a criterion is missing or its limits are not whole numbers in order
     */
    public static function fromArray(array $values): self
    {
        return new self(
            self::limits($values, CriterionKey::Drift, false),
            self::limits($values, CriterionKey::MarginGap, false),
            self::limits($values, CriterionKey::UnbilledMilestone, false),
            self::limits($values, CriterionKey::StaleRemainingWork, false),
            self::limits($values, CriterionKey::MissingWeeklyReport, true),
        );
    }

    /** @param array<array-key, mixed> $values */
    private static function limits(array $values, CriterionKey $key, bool $inclusive): Threshold
    {
        $limits = $values[$key->value] ?? null;
        $orange = is_array($limits) ? ($limits['orange'] ?? null) : null;
        $red = is_array($limits) ? ($limits['rouge'] ?? null) : null;
        if (!is_int($orange) || !is_int($red)) {
            throw new \InvalidArgumentException(sprintf('Seuils « orange » et « rouge » entiers attendus pour le critère « %s ».', $key->value));
        }

        return $inclusive ? Threshold::atLeast($orange, $red) : Threshold::moreThan($orange, $red);
    }
}
