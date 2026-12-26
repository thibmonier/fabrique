<?php

declare(strict_types=1);

namespace App\Temps\Repository;

/** Days a project needs from a profile in a week. */
final readonly class StaffingNeed
{
    public function __construct(public string $projectId, public string $week, public string $profile, public string $days) {}
}
