<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** A person of a project's team, with one cell per week shown. */
final readonly class StaffingPerson
{
    /** @param list<StaffingCell> $cells in the order of the weeks */
    public function __construct(public string $id, public string $name, public string $profile, public array $cells) {}
}
