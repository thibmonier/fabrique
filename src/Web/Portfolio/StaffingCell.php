<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

/** One person, one week, on one project: firm days, provisional days, and days away. No reason for an absence exists to carry (NFR-007). */
final readonly class StaffingCell
{
    public function __construct(public \DateTimeImmutable $week, public Ratio $firm, public Ratio $provisional, public Ratio $absence) {}
}
