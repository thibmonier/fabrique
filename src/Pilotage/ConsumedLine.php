<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * Days worked on a project at a daily cost in cents: one line per person and week.
 *
 * The cost is null when the profile carries no daily rate in the reference data. That is a hole to
 * fix, not a fault: it travels as "not computable" rather than as a zero or an exception (docs/02).
 */
final readonly class ConsumedLine
{
    public function __construct(public Ratio $days, public ?int $dailyCostCents) {}
}
