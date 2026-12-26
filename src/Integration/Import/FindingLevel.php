<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** Whether the line of a finding passes: a blocking finding keeps it out of every total, a tolerated one lets it through with a reserve. */
enum FindingLevel: string
{
    case Blocking = 'bloquante';
    case Tolerated = 'toleree';

    /** What the level means for the line, in the words of the screen. */
    public function explanation(): string
    {
        return match ($this) {
            self::Blocking => 'La ligne est rejetée : elle n\'entre dans aucun total.',
            self::Tolerated => 'La ligne passe ou est ignorée sans rien perdre : à vérifier.',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Blocking => 'Bloquante',
            self::Tolerated => 'Tolérée',
        };
    }
}
