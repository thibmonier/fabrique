<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Http\AccessGate;
use App\Pilotage\Staffing;
use App\Projet\Repository\ProjectReadRepository;
use App\Projet\Repository\ProjectSummary;
use App\Shared\ReferenceDate;
use App\Temps\Repository\StaffingAssignment;
use App\Temps\Repository\StaffingReadRepository;

/**
 * What the staffing screen and GET /api/projets/{id}/staffing read. It starts with the access
 * gate, restricts the projects to the actor's scope, and only then reads: the assignments of
 * those projects, then the absences of the people found on them. Nobody outside the scope is
 * read, so nobody can reach a count, a total or an absence (CLAUDE.md rule 5, NFR-007).
 */
final readonly class StaffingService
{
    public function __construct(
        private AccessGate $gate,
        private AccessPolicy $policy,
        private ProjectReadRepository $projects,
        private StaffingReadRepository $rows,
        private StaffingViewBuilder $builder,
        private ReferenceDate $referenceDate,
        private Staffing $staffing = new Staffing(),
    ) {}

    public function visibleProjects(): StaffingView
    {
        $actor = $this->gate->authorize(Action::StaffingView);

        return $this->view($this->projects->findVisible($this->policy->visibleOwners($actor, Action::StaffingView)));
    }

    /** A project that does not exist and a project of someone else answer the same 404. */
    public function project(string $id): StaffingView
    {
        $project = $this->projects->find($id);
        if (null === $project) {
            $this->gate->missingProject();
        }
        $this->gate->authorize(Action::StaffingView, $project->chefDeProjetId);

        return $this->view([$project]);
    }

    /** @param list<ProjectSummary> $projects */
    private function view(array $projects): StaffingView
    {
        $weeks = $this->staffing->weeks($this->referenceDate->value);
        $first = $weeks[0];
        $last = $weeks[array_key_last($weeks)];
        $ids = array_map(static fn(ProjectSummary $p): string => $p->id, $projects);
        $assignments = $this->rows->assignments($ids, $first, $last);
        $team = array_values(array_unique(array_map(static fn(StaffingAssignment $a): string => $a->collaboratorId, $assignments)));

        return $this->builder->build(
            $projects,
            $weeks,
            $assignments,
            $this->rows->needs($ids, $first, $last),
            $this->rows->absences($team, $first, $last),
        );
    }
}
