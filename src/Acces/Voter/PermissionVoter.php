<?php

declare(strict_types=1);

namespace App\Acces\Voter;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Security\ActorFactory;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Lets templates ask the same policy (`is_granted('note.write', ownerId)`), so a forbidden
 * action is absent from the screen rather than merely refused afterwards.
 *
 * @extends Voter<string, string|null>
 */
final class PermissionVoter extends Voter
{
    public function __construct(private readonly AccessPolicy $policy, private readonly ActorFactory $factory) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return null !== Action::tryFrom($attribute) && (null === $subject || is_string($subject));
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $action = Action::tryFrom($attribute);
        if (null === $action) {
            return false;
        }

        return $this->policy->decide($this->factory->fromUser($token->getUser()), $action, $subject)->isAllowed();
    }
}
