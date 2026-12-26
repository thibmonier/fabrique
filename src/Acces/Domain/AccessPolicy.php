<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/**
 * The single place where rights are decided (CLAUDE.md rule 5). Screens, API and exports all go
 * through it. Pure PHP: no framework, no database.
 *
 * The grants are a literal translation of the table of docs/01, "Utilisateurs": it is not
 * reinterpreted. Anything not listed is refused.
 *
 * Exception to the table: ImportData. docs/01 knows two profiles only and does not say who
 * imports; the backlog calls it an administrator's function (persona P-003) but no such profile
 * exists in the prototype. It is granted to the director, the profile that sees the whole entity,
 * and refused to project managers. To be confirmed by the Product Owner and written into docs/01.
 */
final class AccessPolicy
{
    /** @return Grant how far the role may do the action */
    public function grant(Role $role, Action $action): Grant
    {
        return match ($role) {
            Role::ChefDeProjet => $this->managerGrant($action),
            Role::Directeur => $this->directorGrant($action),
        };
    }

    /**
     * The action by which a role writes remaining work: a project manager enters it, the director
     * adjusts it (docs/01, "Reste à faire"). Read from the table, so the policy stays its only
     * source: a role granted neither writes nothing.
     */
    public function remainingWorkWriteAction(Role $role): Action
    {
        return Grant::None === $this->grant($role, Action::RemainingWorkEnter) ? Action::RemainingWorkAdjust : Action::RemainingWorkEnter;
    }

    /**
     * @param ?string $projectOwnerId collaborator id of the project's manager, when the action targets one project
     */
    public function decide(?Actor $actor, Action $action, ?string $projectOwnerId = null): Decision
    {
        if (null === $actor) {
            return Decision::Unauthenticated;
        }
        if (null !== $projectOwnerId && !$this->canSee($actor, $projectOwnerId)) {
            return Decision::NotFound;
        }

        return Grant::None === $this->grant($actor->role, $action) ? Decision::Forbidden : Decision::Allowed;
    }

    /**
     * Owners whose projects the actor may see: null means every project, an empty list none.
     * Repositories receive this list, so a missing value can only ever hide data, never widen it.
     * The scope is the one the given action grants: staffing follows its own row of docs/01
     * ("Équipes de ses projets"), not the project list's, even if both read alike today.
     *
     * @return list<string>|null
     */
    public function visibleOwners(?Actor $actor, Action $action = Action::ProjectView): ?array
    {
        if (null === $actor) {
            return [];
        }

        return match ($this->grant($actor->role, $action)) {
            Grant::All => null,
            Grant::Own => null === $actor->collaboratorId ? [] : [$actor->collaboratorId],
            Grant::None => [],
        };
    }

    private function canSee(Actor $actor, string $projectOwnerId): bool
    {
        return match ($this->grant($actor->role, Action::ProjectView)) {
            Grant::All => true,
            Grant::Own => '' !== $projectOwnerId && $projectOwnerId === $actor->collaboratorId,
            Grant::None => false,
        };
    }

    private function managerGrant(Action $action): Grant
    {
        return match ($action) {
            Action::ProjectView,
            Action::ProjectMarginView,
            Action::RemainingWorkRead,
            Action::RemainingWorkEnter,
            Action::WeeklyPointRead,
            Action::WeeklyPointEnter,
            Action::NoteRead,
            Action::NoteWrite,
            Action::ArbitrationRequest,
            Action::StaffingView => Grant::Own,
            Action::DailyCostView,
            Action::RemainingWorkAdjust,
            Action::ArbitrationAnswer,
            Action::EntityFinanceView,
            Action::ImportData => Grant::None,
        };
    }

    private function directorGrant(Action $action): Grant
    {
        return match ($action) {
            Action::ProjectView,
            Action::ProjectMarginView,
            Action::DailyCostView,
            Action::RemainingWorkRead,
            Action::RemainingWorkAdjust,
            Action::WeeklyPointRead,
            Action::NoteRead,
            Action::NoteWrite,
            Action::ArbitrationAnswer,
            Action::StaffingView,
            Action::EntityFinanceView,
            Action::ImportData => Grant::All,
            Action::RemainingWorkEnter,
            Action::WeeklyPointEnter,
            Action::ArbitrationRequest => Grant::None,
        };
    }
}
