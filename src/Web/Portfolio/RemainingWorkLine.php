<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** One saved entry of a lot, ready to show: who wrote it and when, never a technical identifier (US-011). */
final readonly class RemainingWorkLine
{
    public function __construct(
        public \DateTimeImmutable $on,
        /** Exact decimal, "42.50". */
        public string $days,
        public string $daysLabel,
        public string $author,
        /** True when the director wrote it: an adjustment, traced as coming from them. */
        public bool $adjustment,
    ) {}
}
