<?php

declare(strict_types=1);

namespace App\Acces\Http;

use App\Acces\Domain\AccessEvent;
use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Decision;
use App\Acces\Journal\AccessJournal;
use App\Acces\Security\CurrentActor;

/**
 * The only door through which screens, API operations and exports ask "may I?". It calls the
 * policy, journals refusals and raises one exception type.
 */
final readonly class AccessGate
{
    public function __construct(
        private AccessPolicy $policy,
        private CurrentActor $currentActor,
        private AccessJournal $journal,
    ) {}

    /**
     * @param ?string $projectOwnerId owner of the targeted project; null for an operation not tied to one project
     *
     * @throws AccessRefusedException
     */
    public function authorize(Action $action, ?string $projectOwnerId = null): Actor
    {
        $actor = $this->currentActor->get();
        $decision = $this->policy->decide($actor, $action, $projectOwnerId);
        if (!$decision->isAllowed() || null === $actor) {
            $this->refuse($decision, $actor, $action);
        }

        return $actor;
    }

    /**
     * For operations open to any authenticated user (their own profile).
     *
     * @throws AccessRefusedException
     */
    public function authorizeAuthenticated(): Actor
    {
        $actor = $this->currentActor->get();
        if (null === $actor) {
            $this->refuse(Decision::Unauthenticated, null, Action::ProjectView);
        }

        return $actor;
    }

    /**
     * Answer for a project that does not exist: exactly what a project hidden from the actor
     * answers, so the two cannot be told apart.
     *
     * @throws AccessRefusedException
     */
    public function missingProject(): never
    {
        $actor = $this->currentActor->get();
        $this->refuse(null === $actor ? Decision::Unauthenticated : Decision::NotFound, $actor, Action::ProjectView);
    }

    private function refuse(Decision $decision, ?Actor $actor, Action $action): never
    {
        $this->journal->record(AccessEvent::AccessRefused, $actor?->userId, null, sprintf('%s: %d', $action->value, $decision->httpStatus()));

        throw new AccessRefusedException(Decision::Allowed === $decision ? Decision::Forbidden : $decision);
    }
}
