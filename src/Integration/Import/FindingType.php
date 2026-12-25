<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** The kinds of anomaly an import reports (docs/03, "Anomalies d'un import"). Values are what the API and the table store. */
enum FindingType: string
{
    case UnknownReference = 'identifiant_inconnu';
    case InvalidLine = 'ligne_invalide';
    case KeyConflict = 'cle_en_conflit';
    case ExactDuplicate = 'doublon_exact';
    case NormalizedIdentifier = 'identifiant_rapproche';
    case AbsentLine = 'ligne_absente';

    public function level(): FindingLevel
    {
        return match ($this) {
            self::UnknownReference, self::InvalidLine, self::KeyConflict => FindingLevel::Blocking,
            self::ExactDuplicate, self::NormalizedIdentifier, self::AbsentLine => FindingLevel::Tolerated,
        };
    }

    /**
     * Whether the line of the file was turned down and counts as rejected in the report. An exact
     * duplicate is tolerated yet still counted: US-003 reports it among the rejects, and its tests pin that.
     */
    public function turnsTheLineDown(): bool
    {
        return !in_array($this, [self::NormalizedIdentifier, self::AbsentLine], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::UnknownReference => 'Identifiant inconnu',
            self::InvalidLine => 'Ligne invalide',
            self::KeyConflict => 'Clé en conflit',
            self::ExactDuplicate => 'Doublon exact',
            self::NormalizedIdentifier => 'Identifiant rapproché',
            self::AbsentLine => 'Ligne absente',
        };
    }
}
