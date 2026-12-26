<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** The history of one lot, newest entry first. */
final readonly class RemainingWorkLot
{
    /** @param non-empty-list<RemainingWorkLine> $lines */
    public function __construct(
        public string $name,
        public array $lines,
        /** True when the retained total (the latest day, all lots together: docs/02) leaves this lot out. */
        public bool $outOfTotal,
    ) {}
}
