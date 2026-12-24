<?php

declare(strict_types=1);

namespace App\Finance\Cost;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Cost lines: Σ days × daily cost of the profile (docs/02, "Coût"). The rate applied is the most
 * recent one whose effective date is on or before the week worked, so a rate change never
 * rewrites the past. This is the only place that turns days into euros.
 *
 * shortcut: reads the Temps tables (temps, collaborateurs) directly rather than through an
 * interface, as the dataset loader does; give Temps a read interface when US-010 adds the costs.
 */
final readonly class CostLineRepository
{
    private const SQL = <<<'SQL'
        SELECT c.id AS collaborateur_id, c.profil AS profil, t.jours AS jours,
               ROUND(t.jours * (
                   SELECT cp.cout_journalier FROM couts_profils cp
                   WHERE cp.profil = c.profil AND cp.valable_a_partir_du <= t.semaine_du
                   ORDER BY cp.valable_a_partir_du DESC LIMIT 1
               ) * 100) AS cout_centimes
        FROM temps t
        JOIN collaborateurs c ON c.id = t.collaborateur_id
        WHERE t.projet_id IN (?)
          AND (?::text IS NULL OR c.site = ?::text)
          AND (?::text IS NULL OR c.profil = ?::text)
          AND (?::text IS NULL OR c.id = ?::text)
          AND (?::text IS NULL OR t.projet_id = ?::text)
        SQL;

    public function __construct(private Connection $connection) {}

    /**
     * @param list<string> $projectIds the projects the actor may see; an empty list yields nothing
     *
     * @return list<CostLine>
     */
    public function lines(array $projectIds, CostFilter $filter): array
    {
        if ([] === $projectIds) {
            return [];
        }
        $params = [$projectIds, $filter->site, $filter->site, $filter->profile, $filter->profile, $filter->collaboratorId, $filter->collaboratorId, $filter->projectId, $filter->projectId];
        $types = [ArrayParameterType::STRING];
        $rows = $this->connection->executeQuery(self::SQL, $params, $types)->fetchAllAssociative();

        return array_map(fn(array $r): CostLine => new CostLine(
            $this->text($r, 'collaborateur_id'),
            $this->text($r, 'profil'),
            (float) $this->text($r, 'jours'),
            (int) $this->text($r, 'cout_centimes'),
        ), $rows);
    }

    /**
     * Daily cost by profile, latest effective rate first (the figure reserved to the director).
     *
     * @return list<array{profil: string, cout_journalier: float, valable_a_partir_du: string}>
     */
    public function currentRates(): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT DISTINCT ON (profil) profil, cout_journalier, valable_a_partir_du FROM couts_profils ORDER BY profil, valable_a_partir_du DESC');

        return array_map(fn(array $r): array => [
            'profil' => $this->text($r, 'profil'),
            'cout_journalier' => (float) $this->text($r, 'cout_journalier'),
            'valable_a_partir_du' => $this->text($r, 'valable_a_partir_du'),
        ], $rows);
    }

    /** @param array<string, mixed> $row */
    private function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException(sprintf('Colonne "%s" inattendue.', $key));
    }
}
