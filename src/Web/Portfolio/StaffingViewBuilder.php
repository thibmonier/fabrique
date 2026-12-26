<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;
use App\Pilotage\Staffing;
use App\Projet\Repository\ProjectSummary;
use App\Temps\Repository\StaffingAbsence;
use App\Temps\Repository\StaffingAssignment;
use App\Temps\Repository\StaffingNeed;

/**
 * Assembles rows already restricted to the visible projects into the view. It sums and groups;
 * the one rule, the uncovered need, is Pilotage's (CLAUDE.md, one rule in one place).
 */
final readonly class StaffingViewBuilder
{
    private const FIRM = 'ferme';
    private const PROVISIONAL = 'provisoire';

    public function __construct(private Staffing $staffing = new Staffing()) {}

    /**
     * @param list<ProjectSummary>     $projects
     * @param list<\DateTimeImmutable> $weeks
     * @param list<StaffingAssignment> $assignments
     * @param list<StaffingNeed>       $needs
     * @param list<StaffingAbsence>    $absences    those of the people found on these projects' teams, and nobody else's
     */
    public function build(array $projects, array $weeks, array $assignments, array $needs, array $absences): StaffingView
    {
        $away = $this->absenceDays($absences);
        $built = array_map(fn(ProjectSummary $p): ProjectStaffing => $this->project($p, $weeks, $assignments, $needs, $away), $projects);

        return new StaffingView($weeks, $built, $this->totals($built, $weeks, $away));
    }

    /**
     * @param list<\DateTimeImmutable>           $weeks
     * @param list<StaffingAssignment>           $assignments
     * @param list<StaffingNeed>                 $needs
     * @param array<string, array<string, Ratio>> $away
     */
    private function project(ProjectSummary $project, array $weeks, array $assignments, array $needs, array $away): ProjectStaffing
    {
        $mine = array_values(array_filter($assignments, static fn(StaffingAssignment $a): bool => $a->projectId === $project->id));
        $ownNeeds = array_values(array_filter($needs, static fn(StaffingNeed $n): bool => $n->projectId === $project->id));

        return new ProjectStaffing(
            $project->id,
            $project->nom,
            $this->people($mine, $weeks, $away),
            array_map(fn(\DateTimeImmutable $w): StaffingWeek => $this->week($w, $mine, $ownNeeds), $weeks),
        );
    }

    /**
     * @param list<StaffingAssignment>            $assignments of one project
     * @param list<\DateTimeImmutable>            $weeks
     * @param array<string, array<string, Ratio>> $away
     *
     * @return list<StaffingPerson>
     */
    private function people(array $assignments, array $weeks, array $away): array
    {
        $byPerson = [];
        foreach ($assignments as $a) {
            $byPerson[$a->collaboratorId][] = $a;
        }

        return array_values(array_map(fn(array $rows): StaffingPerson => new StaffingPerson(
            $rows[0]->collaboratorId,
            $rows[0]->collaboratorName,
            $rows[0]->profile,
            array_map(fn(\DateTimeImmutable $w): StaffingCell => $this->cell($w, $rows, $away[$rows[0]->collaboratorId][$w->format('Y-m-d')] ?? Ratio::fromInt(0)), $weeks),
        ), $byPerson));
    }

    /** @param non-empty-list<StaffingAssignment> $rows one person's assignments on one project */
    private function cell(\DateTimeImmutable $week, array $rows, Ratio $absence): StaffingCell
    {
        return new StaffingCell($week, $this->days($rows, $week, self::FIRM), $this->days($rows, $week, self::PROVISIONAL), $absence);
    }

    /**
     * @param list<StaffingAssignment> $assignments of one project
     * @param list<StaffingNeed>       $needs       of the same project
     */
    private function week(\DateTimeImmutable $week, array $assignments, array $needs): StaffingWeek
    {
        $needed = $this->neededByProfile($needs, $week);
        $coverage = $this->staffing->coverage($needed, $this->assignedByProfile($assignments, $week));

        return new StaffingWeek(
            $week,
            $this->days($assignments, $week, self::FIRM),
            $this->days($assignments, $week, self::PROVISIONAL),
            array_reduce($needed, static fn(Ratio $sum, Ratio $d): Ratio => $sum->add($d), Ratio::fromInt(0)),
            $this->staffing->uncovered($coverage),
            $coverage,
        );
    }

    /**
     * @param list<StaffingNeed> $needs
     *
     * @return array<string, Ratio>
     */
    private function neededByProfile(array $needs, \DateTimeImmutable $week): array
    {
        $needed = [];
        foreach ($needs as $need) {
            if ($need->week === $week->format('Y-m-d')) {
                $needed[$need->profile] = ($needed[$need->profile] ?? Ratio::fromInt(0))->add(Ratio::fromDecimal($need->days));
            }
        }

        return $needed;
    }

    /**
     * Firm and provisional days alike: a provisional assignment is a person planned on the need.
     *
     * @param list<StaffingAssignment> $assignments
     *
     * @return array<string, Ratio>
     */
    private function assignedByProfile(array $assignments, \DateTimeImmutable $week): array
    {
        $assigned = [];
        foreach ($assignments as $a) {
            if ($a->week === $week->format('Y-m-d')) {
                $assigned[$a->profile] = ($assigned[$a->profile] ?? Ratio::fromInt(0))->add(Ratio::fromDecimal($a->days));
            }
        }

        return $assigned;
    }

    /** @param list<StaffingAssignment> $assignments */
    private function days(array $assignments, \DateTimeImmutable $week, string $status): Ratio
    {
        $sum = Ratio::fromInt(0);
        foreach ($assignments as $a) {
            if ($a->week === $week->format('Y-m-d') && $a->status === $status) {
                $sum = $sum->add(Ratio::fromDecimal($a->days));
            }
        }

        return $sum;
    }

    /**
     * @param list<StaffingAbsence> $absences
     *
     * @return array<string, array<string, Ratio>> by person, then by Monday
     */
    private function absenceDays(array $absences): array
    {
        $away = [];
        foreach ($absences as $absence) {
            $away[$absence->collaboratorId][$absence->week] = Ratio::fromDecimal($absence->days);
        }

        return $away;
    }

    /**
     * Each person counts once, even when they sit on several visible teams.
     *
     * @param list<ProjectStaffing>               $projects
     * @param list<\DateTimeImmutable>            $weeks
     * @param array<string, array<string, Ratio>> $away
     *
     * @return list<StaffingTotal>
     */
    private function totals(array $projects, array $weeks, array $away): array
    {
        $totals = [];
        foreach ($weeks as $i => $week) {
            $uncovered = array_reduce($projects, static fn(Ratio $sum, ProjectStaffing $p): Ratio => $sum->add($p->weeks[$i]->uncovered), Ratio::fromInt(0));
            $absence = array_reduce($away, static fn(Ratio $sum, array $ofPerson): Ratio => $sum->add($ofPerson[$week->format('Y-m-d')] ?? Ratio::fromInt(0)), Ratio::fromInt(0));
            $totals[] = new StaffingTotal($week, $uncovered, $absence);
        }

        return $totals;
    }
}
