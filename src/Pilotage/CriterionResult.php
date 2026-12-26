<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The outcome of one criterion for one project: a status, or "not evaluable" with its reason.
 * A criterion that cannot be evaluated is never green (docs/02): it has no status at all.
 */
final readonly class CriterionResult
{
    /**
     * @param ?Status $status null when the criterion could not be evaluated
     * @param ?Ratio $value   the measured figure, in the unit of the key; null when there is nothing to measure
     * @param ?Ratio $limit   the limit the value crossed, in the same unit; null when green
     */
    private function __construct(
        public CriterionKey $key,
        public ?Status $status,
        public ?Reason $reason,
        public ?Ratio $value,
        public ?Ratio $limit,
    ) {}

    public static function evaluated(CriterionKey $key, Status $status, ?Ratio $value, ?Ratio $limit = null): self
    {
        return new self($key, $status, null, $value, Status::Green === $status ? null : $limit);
    }

    public static function notEvaluable(CriterionKey $key, Reason $reason): self
    {
        return new self($key, null, $reason, null, null);
    }

    /** The "not evaluable" result of the first input that cannot be calculated, or null when all of them can. */
    public static function missing(CriterionKey $key, Indicator ...$inputs): ?self
    {
        foreach ($inputs as $input) {
            if ($input instanceof NotComputable) {
                return self::notEvaluable($key, $input->reason);
            }
        }

        return null;
    }

    /** Orange or red. */
    public function triggered(): bool
    {
        return null !== $this->status && Status::Green !== $this->status;
    }
}
