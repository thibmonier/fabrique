<?php

declare(strict_types=1);

namespace App\Suivi\Status;

use Doctrine\DBAL\Connection;

/**
 * Reads the status history. It checks no right: whoever calls it has already passed the gate of
 * the project (docs/03), the same one as for the current status.
 */
final readonly class StatusHistoryReader
{
    private const COLUMNS = 'calcule_le, ancien_statut, nouveau_statut, critere_declencheur, motifs';

    public function __construct(private Connection $connection) {}

    /** @return list<StatusChange> oldest first */
    public function forProject(string $projectId): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT ' . self::COLUMNS . ' FROM historique_statuts WHERE projet_id = ? ORDER BY calcule_le, id', [$projectId]);

        return array_map($this->change(...), $rows);
    }

    /** The change that made the status what it is now; null when the project was never recorded. */
    public function latest(string $projectId): ?StatusChange
    {
        $row = $this->connection->fetchAssociative('SELECT ' . self::COLUMNS . ' FROM historique_statuts WHERE projet_id = ? ORDER BY calcule_le DESC, id DESC LIMIT 1', [$projectId]);

        return false === $row ? null : $this->change($row);
    }

    /** @return list<array<string, ?string>> */
    private static function reasons(mixed $decoded): array
    {
        $reasons = [];
        foreach (is_array($decoded) ? $decoded : [] as $reason) {
            $line = [];
            foreach (is_array($reason) ? $reason : [] as $key => $value) {
                $line[(string) $key] = is_scalar($value) ? (string) $value : null;
            }
            $reasons[] = $line;
        }

        return $reasons;
    }

    /** @param array<string, mixed> $row */
    private function change(array $row): StatusChange
    {
        /** @var mixed $reasons */
        $reasons = json_decode(is_string($row['motifs']) ? $row['motifs'] : '[]', true, 512, JSON_THROW_ON_ERROR);

        return new StatusChange(
            new \DateTimeImmutable(is_string($row['calcule_le']) ? $row['calcule_le'] : throw new \UnexpectedValueException('Date inattendue.')),
            is_string($row['ancien_statut']) ? $row['ancien_statut'] : null,
            is_string($row['nouveau_statut']) ? $row['nouveau_statut'] : throw new \UnexpectedValueException('Statut inattendu.'),
            is_string($row['critere_declencheur']) ? $row['critere_declencheur'] : null,
            self::reasons($reasons),
        );
    }
}
