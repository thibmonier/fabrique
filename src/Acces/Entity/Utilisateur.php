<?php

declare(strict_types=1);

namespace App\Acces\Entity;

use App\Acces\Domain\Role;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A local account (docs/01: local accounts with password). Only the Argon2id hash is stored (NFR-004).
 */
#[ORM\Entity]
#[ORM\Table(name: 'utilisateurs')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @param non-empty-string $email
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 8)]
        private readonly string $id,
        #[ORM\Column(length: 180, unique: true)]
        private readonly string $email,
        #[ORM\Column(length: 120)]
        private readonly string $nom,
        #[ORM\Column(length: 20, enumType: Role::class)]
        private readonly Role $role,
        /** Dataset identifier of the project manager (collaborateurs.id); null for the director. */
        #[ORM\Column(length: 8, nullable: true)]
        private readonly ?string $collaborateurId,
        #[ORM\Column(length: 255)]
        private string $motDePasse,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    /** @return non-empty-string */
    public function getEmail(): string
    {
        return $this->email;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getCollaborateurId(): ?string
    {
        return $this->collaborateurId;
    }

    public function getPassword(): string
    {
        return $this->motDePasse;
    }

    /** @return non-empty-string */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return ['ROLE_USER', $this->role->securityRole()];
    }
}
