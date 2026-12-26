<?php

declare(strict_types=1);

namespace App\Projet\RemainingWork;

use Doctrine\DBAL\Connection;

/**
 * Write interface of the Projet module for remaining work: the only way another module records an
 * entry. The table is keyed by (projet_id, lot, date_saisie) and is history by design: an entry of
 * another day is added, an entry of the same day replaces the one it was typed over.
 */
final readonly class RemainingWorkWriter
{
    /**
     * The same single statement as the import's upsert (Upsert), with the opposite outcome on a
     * clash: the update only goes through when the row still holds the value the author saw. No
     * read-then-write, so two simultaneous writers cannot both win (US-011, "Saisie concurrente").
     */
    private const string RECORD = <<<'SQL'
        INSERT INTO reste_a_faire (projet_id, lot, date_saisie, jours, auteur_id)
        VALUES (:project, :lot, :on, :days, :author)
        ON CONFLICT (projet_id, lot, date_saisie)
        DO UPDATE SET jours = EXCLUDED.jours, auteur_id = EXCLUDED.auteur_id
        WHERE reste_a_faire.jours = :expected
        RETURNING (xmax = 0) AS created
        SQL;

    public function __construct(private Connection $connection) {}

    /**
     * @param ?string $expectedDays the days this lot held for this day when the author looked, null when it held none
     *
     * @throws RemainingWorkConflict when the lot holds, for this day, something other than what the author saw
     */
    public function record(RemainingWorkEntry $entry, ?string $expectedDays): void
    {
        // fetchOne() answers false both for "no row" and for a row holding false: count the rows instead.
        $written = $this->connection->fetchFirstColumn(self::RECORD, [
            'project' => $entry->projectId,
            'lot' => $entry->lot,
            'on' => $entry->on->format('Y-m-d'),
            'days' => $entry->days,
            'author' => $entry->authorId,
            'expected' => $expectedDays,
        ]);
        if ([] === $written) {
            throw new RemainingWorkConflict($this->daysOf($entry));
        }
    }

    private function daysOf(RemainingWorkEntry $entry): ?string
    {
        $days = $this->connection->fetchOne('SELECT jours FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$entry->projectId, $entry->lot, $entry->on->format('Y-m-d')]);

        return is_scalar($days) ? (string) $days : null;
    }
}
