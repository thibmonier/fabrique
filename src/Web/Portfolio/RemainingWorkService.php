<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Http\AccessGate;
use App\Acces\Security\CurrentActor;
use App\Projet\RemainingWork\InvalidRemainingWork;
use App\Projet\RemainingWork\RemainingWorkConflict;
use App\Projet\RemainingWork\RemainingWorkEntry;
use App\Projet\RemainingWork\RemainingWorkWriter;
use App\Projet\Repository\ProjectReadRepository;
use App\Projet\Repository\ProjectSummary;
use App\Shared\ReferenceDate;

/**
 * The single entry point to remaining work: the project sheet and PUT /api/projets/{id}/lots/{lot}/reste-a-faire
 * both call it, so they cannot grant different rights or accept different values (CLAUDE.md rule 5, US-011).
 * The author and the day come from the server, never from the caller; the figures and the status
 * are recalculated by the services every read already uses, so nothing is calculated here.
 */
final readonly class RemainingWorkService
{
    public function __construct(
        private AccessGate $gate,
        private AccessPolicy $policy,
        private CurrentActor $currentActor,
        private ProjectReadRepository $projects,
        private RemainingWorkWriter $writer,
        private RemainingWorkRepository $entries,
        private ProjectStatusService $statuses,
        private ReferenceDate $referenceDate,
    ) {}

    /**
     * Saves the days of a lot for today and answers the entry with the project's recalculated health, the status
     * history being updated by that same recalculation (FR-020).
     *
     * @param ?string $rawExpected what the lot held for today when the author looked; null or empty when it held nothing
     *
     * @throws InvalidRemainingWork    when the lot or the days are refused; nothing is written
     * @throws RemainingWorkConflict   when the lot holds, for today, something else than the author saw; nothing is written
     */
    public function record(string $projectId, string $lot, string $rawDays, ?string $rawExpected): RemainingWorkReceipt
    {
        $project = $this->project($projectId);
        $actor = $this->gate->authorize($this->writeAction(), $project->chefDeProjetId);
        $entry = RemainingWorkEntry::create($projectId, $lot, $rawDays, $this->referenceDate->value, $actor->collaboratorId ?? $actor->userId);
        $this->writer->record($entry, $this->expected($rawExpected));

        return new RemainingWorkReceipt($entry, $this->statuses->forProject($projectId));
    }

    /** @return list<RemainingWorkLot> */
    public function history(string $projectId): array
    {
        $project = $this->project($projectId);
        $this->gate->authorize(Action::RemainingWorkRead, $project->chefDeProjetId);

        return $this->entries->history($projectId);
    }

    /** What a lot holds for today: the value to hand back with the next entry, so a concurrent one is detected. */
    public function daysToday(string $projectId, string $lot): ?string
    {
        $project = $this->project($projectId);
        $this->gate->authorize(Action::RemainingWorkRead, $project->chefDeProjetId);

        return $this->entries->daysOn($projectId, trim($lot), $this->referenceDate->value);
    }

    private function project(string $id): ProjectSummary
    {
        return $this->projects->find($id) ?? $this->gate->missingProject();
    }

    /** A project manager enters, the director adjusts: the policy says which action a role writes with. */
    private function writeAction(): Action
    {
        $actor = $this->currentActor->get();

        return null === $actor ? Action::RemainingWorkEnter : $this->policy->remainingWorkWriteAction($actor->role);
    }

    private function expected(?string $raw): ?string
    {
        if (null === $raw || '' === trim($raw)) {
            return null;
        }
        try {
            return RemainingWorkEntry::parseDays($raw);
        } catch (InvalidRemainingWork $invalid) {
            throw new InvalidRemainingWork('La valeur précédente est illisible : rechargez la fiche.', 'valeur_precedente', $invalid);
        }
    }
}
