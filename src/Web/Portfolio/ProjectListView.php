<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Computed;
use App\Pilotage\Ratio;

/**
 * The projects an actor may see, with their health, drift, margin and next milestone, in the order
 * of a sort. The screen and the API both read it, so they cannot order differently (US-009, NFR-010).
 * It compares figures calculated by Pilotage and calculates none.
 */
final readonly class ProjectListView
{
    /**
     * @param list<ProjectListRow> $rows already in the order of $sort
     * @param float $soldDays the sum over exactly these rows, as in VisibleProjects
     */
    private function __construct(public array $rows, public ProjectSort $sort, public float $soldDays, public float $contractAmount) {}

    /** @param list<ProjectListRow> $rows */
    public static function sorted(array $rows, ProjectSort $sort, float $soldDays, float $contractAmount): self
    {
        usort($rows, static fn(ProjectListRow $a, ProjectListRow $b): int => match ($sort) {
            ProjectSort::Drift => self::byDrift($a, $b),
            ProjectSort::NextMilestone => $a->project->dateJalon <=> $b->project->dateJalon,
        } ?: $a->project->id <=> $b->project->id);

        return new self($rows, $sort, $soldDays, $contractAmount);
    }

    /**
     * Greatest drift first. A drift that cannot be calculated is not a zero: it goes after every
     * calculated one, whatever their sign (docs/02, "Valeurs non calculables").
     */
    private static function byDrift(ProjectListRow $a, ProjectListRow $b): int
    {
        $left = self::drift($a);
        $right = self::drift($b);

        return match (true) {
            null === $left && null === $right => 0,
            null === $left => 1,
            null === $right => -1,
            default => $right->compareTo($left),
        };
    }

    private static function drift(ProjectListRow $row): ?Ratio
    {
        $drift = $row->health->indicators->drift;

        return $drift instanceof Computed ? $drift->value : null;
    }
}
