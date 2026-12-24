<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/** Who is acting: the identity the policy reasons about, free of any framework type. */
final readonly class Actor
{
    public function __construct(
        public string $userId,
        public Role $role,
        /** Dataset identifier of the project manager; null for the director. */
        public ?string $collaboratorId,
    ) {}
}
