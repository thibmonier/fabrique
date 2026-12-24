<?php

declare(strict_types=1);

namespace App\Pilotage;

/** Days worked on a project at a daily cost in cents: one line per person and week. */
final readonly class ConsumedLine
{
    public function __construct(public Ratio $days, public int $dailyCostCents) {}
}
