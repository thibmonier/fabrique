<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;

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

    /**
     * What the page title states (US-035): the uncovered need over the whole horizon. This sums the
     * weeks Pilotage already calculated; it is no new rule, and no figure of a title is ever frozen
     * in the template.
     */
    public function uncoveredTotal(): Ratio
    {
        return array_reduce($this->totals, static fn(Ratio $sum, StaffingTotal $t): Ratio => $sum->add($t->uncovered), Ratio::fromInt(0));
    }

    public function weeksWithAnUncoveredNeed(): int
    {
        return count(array_filter($this->totals, static fn(StaffingTotal $t): bool => !$t->uncovered->isZero()));
    }
}
