<?php

declare(strict_types=1);

namespace App\Temps\Repository;

/**
 * Days a person is away in a week. There is no reason here and no column to hold one: an absence
 * reason can be health data, docs/01 does not ask for it and rule 11 forbids logging it (NFR-007).
 */
final readonly class StaffingAbsence
{
    public function __construct(public string $collaboratorId, public string $week, public string $days) {}
}
