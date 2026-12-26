<?php

declare(strict_types=1);

namespace App\Suivi\Status;

use Doctrine\DBAL\Connection;

final readonly class DbalStatusHistoryWriter implements StatusHistoryWriter
{
    // One statement decides and writes: two concurrent reads of the same project cannot both pass
    // the "changed" test and add the same line twice.
    private const INSERT = <<<'SQL'
        INSERT INTO historique_statuts (projet_id, calcule_le, ancien_statut, nouveau_statut, critere_declencheur, motifs)
        SELECT :project, :on, last.nouveau_statut, :status, :trigger, :reasons
        FROM (SELECT 1) AS one
        LEFT JOIN LATERAL (
            SELECT nouveau_statut FROM historique_statuts
            WHERE projet_id = :project ORDER BY calcule_le DESC, id DESC LIMIT 1
        ) AS last ON true
        WHERE last.nouveau_statut IS DISTINCT FROM :status
        SQL;

    public function __construct(private Connection $connection) {}

    public function record(StatusSnapshot $snapshot, \DateTimeImmutable $on): bool
    {
        $added = $this->connection->executeStatement(self::INSERT, [
            'project' => $snapshot->projectId,
            'on' => $on->format('Y-m-d'),
            'status' => $snapshot->status,
            'trigger' => $snapshot->trigger,
            'reasons' => json_encode($snapshot->reasons, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);

        return 1 === $added;
    }
}
