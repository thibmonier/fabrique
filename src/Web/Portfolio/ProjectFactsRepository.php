<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\ConsumedLine;
use App\Pilotage\ProjectFacts;
use App\Pilotage\Ratio;
use App\Shared\ReferenceDate;
use Doctrine\DBAL\Connection;

/**
 * Turns the rows of other modules into the plain facts Pilotage calculates from (docs/05: Pilotage
 * never sees their entities). Read only. The conventions of docs/02 are applied here: weeks started
 * before the reference date, and the latest remaining-work entry, all lots together.
 *
 * shortcut: reads the Projet, Temps and Finance tables directly, as CostLineRepository does; give
 * those modules read interfaces when US-010 builds the project sheet.
 */
final readonly class ProjectFactsRepository
{
    private const CONSUMED = <<<'SQL'
        SELECT t.jours AS days,
               ROUND((SELECT cp.cout_journalier FROM couts_profils cp
                      WHERE cp.profil = c.profil AND cp.valable_a_partir_du <= t.semaine_du
                      ORDER BY cp.valable_a_partir_du DESC LIMIT 1) * 100) AS cost_cents
        FROM temps t JOIN collaborateurs c ON c.id = t.collaborateur_id
        WHERE t.projet_id = ? AND t.semaine_du < ?
        SQL;

    private const REMAINING = <<<'SQL'
        SELECT SUM(jours) FROM reste_a_faire
        WHERE projet_id = ? AND date_saisie = (SELECT MAX(date_saisie) FROM reste_a_faire WHERE projet_id = ? AND date_saisie <= ?)
        SQL;

    public function __construct(private Connection $connection, private ReferenceDate $referenceDate) {}

    public function find(string $projectId): ?ProjectFacts
    {
        $project = $this->connection->fetchAssociative('SELECT jours_vendus, ROUND(montant_contrat * 100) AS contract_cents FROM projets WHERE id = ?', [$projectId]);
        if (false === $project) {
            return null;
        }
        $sold = $project['jours_vendus'];

        return new ProjectFacts(
            $projectId,
            null === $sold ? null : Ratio::fromDecimal($this->text($sold)),
            (int) $this->text($project['contract_cents']),
            $this->consumed($projectId),
            $this->remaining($projectId),
            $this->invoicedCents($projectId),
        );
    }

    /** @return list<ConsumedLine> */
    private function consumed(string $projectId): array
    {
        $rows = $this->connection->fetchAllAssociative(self::CONSUMED, [$projectId, $this->referenceDate->value->format('Y-m-d')]);

        return array_map(fn(array $row): ConsumedLine => new ConsumedLine(
            Ratio::fromDecimal($this->text($row['days'])),
            // A time entry whose profile has no rate yet is a hole in the reference data. It is
            // reported as "not computable" and turns the project orange (docs/02): neither a cost
            // of zero, which would overstate every margin, nor a 500, which would hide the hole.
            null === ($row['cost_cents'] ?? null) ? null : (int) $this->text($row['cost_cents']),
        ), $rows);
    }

    private function remaining(string $projectId): ?Ratio
    {
        $days = $this->connection->fetchOne(self::REMAINING, [$projectId, $projectId, $this->referenceDate->value->format('Y-m-d')]);

        return null === $days || false === $days ? null : Ratio::fromDecimal($this->text($days));
    }

    private function invoicedCents(string $projectId): int
    {
        $cents = $this->connection->fetchOne('SELECT COALESCE(SUM(ROUND(montant * 100)), 0) FROM echeances WHERE projet_id = ? AND etat IN (\'facturé\', \'encaissé\')', [$projectId]);

        return (int) $this->text($cents);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException('Valeur de colonne inattendue.');
    }
}
