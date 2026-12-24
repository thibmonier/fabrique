<?php

declare(strict_types=1);

namespace App\Finance\Cost;

/** Days worked by one person on one project during one week, and what they cost. */
final readonly class CostLine
{
    public function __construct(
        public string $collaboratorId,
        public string $profile,
        public float $days,
        public int $costCents,
    ) {}
}
