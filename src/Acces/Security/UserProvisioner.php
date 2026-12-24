<?php

declare(strict_types=1);

namespace App\Acces\Security;

use App\Acces\Domain\Role;
use App\Acces\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

/** Creates accounts: the one place where a plain password becomes a hash. */
final readonly class UserProvisioner
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PasswordHasherFactoryInterface $hasherFactory,
        private PasswordPolicy $policy,
    ) {}

    /** @throws \InvalidArgumentException when the password does not satisfy the policy */
    public function create(string $id, string $email, string $nom, Role $role, ?string $collaborateurId, string $plainPassword): Utilisateur
    {
        $email = mb_strtolower(trim($email));
        if ('' === $email) {
            throw new \InvalidArgumentException('Adresse e-mail obligatoire.');
        }
        $violations = $this->policy->violations($plainPassword, $email);
        if ([] !== $violations) {
            throw new \InvalidArgumentException(implode(' ', $violations));
        }
        $hash = $this->hasherFactory->getPasswordHasher(Utilisateur::class)->hash($plainPassword);
        $user = new Utilisateur($id, $email, $nom, $role, $collaborateurId, $hash);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
