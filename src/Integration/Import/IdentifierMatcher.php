<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Projet\Write\ProjectWriter;
use App\Temps\Write\CollaboratorWriter;

/**
 * INT-01: matches an identifier written in a file with the referential, by the rule of docs/03
 * ("Rapprochement des identifiants"): as written first, then trimmed and upper-cased, nothing more.
 * Anything it cannot match is unknown; it never guesses (`P 003`, `P03`).
 */
final readonly class IdentifierMatcher
{
    public function __construct(private ProjectWriter $projects, private CollaboratorWriter $collaborators) {}

    /** @return ?string the identifier of the referential, null when the file's one is unknown */
    public function match(string $kind, string $raw): ?string
    {
        if ($this->exists($kind, $raw)) {
            return $raw;
        }
        $normalized = self::normalize($raw);

        return $normalized !== $raw && $this->exists($kind, $normalized) ? $normalized : null;
    }

    public static function normalize(string $raw): string
    {
        return mb_strtoupper((string) preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $raw));
    }

    private function exists(string $kind, string $identifier): bool
    {
        return match ($kind) {
            'projet' => $this->projects->exists($identifier),
            'collaborateur' => $this->collaborators->exists($identifier),
            default => throw new \LogicException(sprintf('Unknown kind of reference: %s.', $kind)),
        };
    }
}
