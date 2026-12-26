<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

/** A week over the projects the actor may see: the uncovered need, and the absence days of the people of those teams. */
final readonly class StaffingTotal
{
    public function __construct(public \DateTimeImmutable $week, public Ratio $uncovered, public Ratio $absence) {}
}
