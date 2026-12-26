<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** The staffing of one project over the weeks shown. */
final readonly class ProjectStaffing
{
    /**
     * @param list<StaffingPerson> $people
     * @param list<StaffingWeek>   $weeks
     */
    public function __construct(public string $id, public string $name, public array $people, public array $weeks) {}

    /** No assignment on any of the weeks: the screen says so instead of showing an empty grid. */
    public function isEmpty(): bool
    {
        return [] === $this->people;
    }
}
