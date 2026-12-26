<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The staffing of the projects an actor may see, over the weeks from the reference date. The screen
 * and the API both read it, so they cannot show different figures (PRJ-08, NFR-010). It calculates
 * nothing: the uncovered need comes from Pilotage.
 */
final readonly class StaffingView
{
    /**
     * @param list<\DateTimeImmutable> $weeks
     * @param list<ProjectStaffing>    $projects
     * @param list<StaffingTotal>      $totals   one per week, over exactly these projects
     */
    public function __construct(public array $weeks, public array $projects, public array $totals) {}
}
