<?php

declare(strict_types=1);

namespace App\Acces\Security;

use App\Acces\Domain\Actor;
use App\Acces\Entity\Utilisateur;
use Symfony\Component\Security\Core\User\UserInterface;

/** Translates the framework's user into the identity the policy reasons about. */
final class ActorFactory
{
    public function fromUser(?UserInterface $user): ?Actor
    {
        if (!$user instanceof Utilisateur) {
            return null;
        }

        return new Actor($user->getId(), $user->getRole(), $user->getCollaborateurId());
    }
}
