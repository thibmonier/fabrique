<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\ProfileCoverage;
use App\Pilotage\Ratio;

/** A project's week: what is planned, what is needed, and the need nobody covers (calculated by Pilotage). */
final readonly class StaffingWeek
{
    /** @param list<ProfileCoverage> $coverage the profiles somebody needs this week */
    public function __construct(
        public \DateTimeImmutable $week,
        public Ratio $firm,
        public Ratio $provisional,
        public Ratio $needed,
        public Ratio $uncovered,
        public array $coverage,
    ) {}
}
