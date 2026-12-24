<?php

declare(strict_types=1);

namespace App\Acces\Masking;

/** What one person adds to a cost total, after every visibility filter has been applied. */
final readonly class CostContribution
{
    public function __construct(
        public string $collaboratorId,
        public string $profile,
        public float $days,
        public int $costCents,
    ) {}
}
