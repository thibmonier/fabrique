<?php

declare(strict_types=1);

namespace App\Temps\Repository;

/** Days planned for a person on a project in a week: firm (`ferme`) or provisional (`provisoire`). */
final readonly class StaffingAssignment
{
    public function __construct(
        public string $collaboratorId,
        public string $collaboratorName,
        public string $profile,
        public string $projectId,
        public string $week,
        public string $days,
        public string $status,
    ) {}
}
