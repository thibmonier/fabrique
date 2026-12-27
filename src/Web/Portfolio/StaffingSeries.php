<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The weeks of a project's staffing chart: firm, provisional and needed days, and the need nobody
 * covers. They are those of the staffing screen, taken from the service that screen and
 * GET /api/projets/{id}/staffing call, rights included: a project the actor may not see is refused
 * there, and the sheet never reaches this point (US-013, NFR-010).
 */
final readonly class StaffingSeries
{
    public function __construct(private StaffingService $staffing) {}

    /** @return list<StaffingWeek> */
    public function forProject(string $projectId): array
    {
        return $this->staffing->project($projectId)->projects[0]->weeks;
    }
}
