<?php

declare(strict_types=1);

namespace App\Acces\Security;

/**
 * Password rules of rule 11: 15 characters minimum, at least 64 accepted, no composition rules.
 * shortcut: no check against lists of common or compromised passwords; add one (offline list or
 * k-anonymity service) before real accounts exist.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 15;
    public const MAX_LENGTH = 128;

    /** @return list<string> reasons the password is refused, in French; empty when acceptable */
    public function violations(string $password, string $email): array
    {
        $length = mb_strlen($password);
        $violations = [];
        if ($length < self::MIN_LENGTH) {
            $violations[] = sprintf('Le mot de passe doit comporter au moins %d caractères.', self::MIN_LENGTH);
        }
        if ($length > self::MAX_LENGTH) {
            $violations[] = sprintf('Le mot de passe ne doit pas dépasser %d caractères.', self::MAX_LENGTH);
        }
        if ('' !== $email && 0 === strcasecmp($password, $email)) {
            $violations[] = 'Le mot de passe ne doit pas être l\'adresse e-mail.';
        }

        return $violations;
    }
}
