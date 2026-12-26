<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;
use Doctrine\DBAL\Connection;

/**
 * Reads the entries of a project, with the name of who wrote them. Read only, and no right is
 * decided here: RemainingWorkService checks it first, as the other repositories of this folder rely
 * on their caller.
 *
 * shortcut: joins `collaborateurs` and `utilisateurs` directly to name an author (a project manager
 * is identified by a collaborator id, the director by an account id); give Acces a read interface
 * when a second screen needs author names.
 */
final readonly class RemainingWorkRepository
{
    private const string HISTORY = <<<'SQL'
        SELECT r.lot, r.date_saisie, r.jours, COALESCE(c.nom, u.nom, r.auteur_id) AS author, COALESCE(u.role = 'directeur', FALSE) AS adjustment
        FROM reste_a_faire r
        LEFT JOIN collaborateurs c ON c.id = r.auteur_id
        LEFT JOIN utilisateurs u ON u.id = r.auteur_id
        WHERE r.projet_id = ?
        ORDER BY r.lot, r.date_saisie DESC
        SQL;

    public function __construct(private Connection $connection) {}

    /** @return list<RemainingWorkLot> */
    public function history(string $projectId): array
    {
        $byLot = [];
        foreach ($this->connection->fetchAllAssociative(self::HISTORY, [$projectId]) as $row) {
            $byLot[$this->text($row['lot'])][] = new RemainingWorkLine(
                new \DateTimeImmutable($this->text($row['date_saisie'])),
                $this->text($row['jours']),
                NumberFormat::days(Ratio::fromDecimal($this->text($row['jours']))),
                $this->text($row['author']),
                (bool) $row['adjustment'],
            );
        }
        $latest = $this->latestDay($byLot);

        return array_map(
            static fn(string $name, array $lines): RemainingWorkLot => new RemainingWorkLot($name, $lines, $lines[0]->on < $latest),
            array_keys($byLot),
            $byLot,
        );
    }

    /** The days a lot holds for one day, null when it holds none: the value the next writer must have seen. */
    public function daysOn(string $projectId, string $lot, \DateTimeImmutable $on): ?string
    {
        $days = $this->connection->fetchOne('SELECT jours FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$projectId, $lot, $on->format('Y-m-d')]);

        return false === $days || null === $days ? null : $this->text($days);
    }

    /** @param array<string, non-empty-list<RemainingWorkLine>> $byLot */
    private function latestDay(array $byLot): \DateTimeImmutable
    {
        $days = array_map(static fn(array $lines): \DateTimeImmutable => $lines[0]->on, $byLot);

        return [] === $days ? new \DateTimeImmutable('@0') : max($days);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException('Valeur de colonne inattendue.');
    }
}
