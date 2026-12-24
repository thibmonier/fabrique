<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/**
 * Outcome of a rights check. NotFound is distinct from Forbidden on purpose: a project that is
 * not visible to the actor must answer 404, because a 403 would reveal that it exists.
 */
enum Decision
{
    case Allowed;
    case Unauthenticated;
    case Forbidden;
    case NotFound;

    public function isAllowed(): bool
    {
        return self::Allowed === $this;
    }

    public function httpStatus(): int
    {
        return match ($this) {
            self::Allowed => 200,
            self::Unauthenticated => 401,
            self::Forbidden => 403,
            self::NotFound => 404,
        };
    }
}
