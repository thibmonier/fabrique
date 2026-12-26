<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\ConsumedLine;
use App\Pilotage\ProjectFacts;
use App\Pilotage\Ratio;
use App\Pilotage\StatusFacts;

/**
 * Builds the facts of a project straight from the fictional CSV files, independently of the
 * database and of the importers: the calculation tests need no infrastructure (CT-03).
 * The rules of docs/02 ("Conventions") are applied here, where the raw rows become facts:
 * weeks started before the reference date, latest remaining-work entry over all lots.
 */
final class DatasetFacts
{
    private const INVOICED_STATES = ['facturé', 'encaissé'];

    /** @var array<string, list<array<string, string>>> */
    private array $tables = [];

    public function __construct(private readonly string $directory, private readonly string $referenceDate, private readonly string $projectsDirectory = '') {}

    public static function main(): self
    {
        return new self(self::dataPath(), '2027-01-18');
    }

    public static function edgeCases(): self
    {
        return new self(self::dataPath(), '2027-01-18', self::dataPath() . '/cas-limites');
    }

    public static function dataPath(): string
    {
        return dirname(__DIR__, 2) . '/data';
    }

    /** @return list<string> */
    public function projectIds(): array
    {
        return array_map(static fn(array $r): string => $r['id'], $this->table('projets', true));
    }

    public function facts(string $projectId): ProjectFacts
    {
        $project = $this->project($projectId);

        return new ProjectFacts(
            $projectId,
            '' === $project['jours_vendus'] ? null : Ratio::fromDecimal($project['jours_vendus']),
            (int) round((float) $project['montant_contrat'] * 100),
            $this->consumedLines($projectId),
            $this->remaining($projectId),
            $this->invoicedCents($projectId),
        );
    }

    /**
     * The dates the status criteria read (docs/02, "Statut d'un projet"), selected the way the
     * database repository selects them: only what is dated before the reference date counts.
     */
    public function statusFacts(string $projectId): StatusFacts
    {
        $today = new \DateTimeImmutable($this->referenceDate);
        $overdue = [];
        foreach ($this->table('echeances') as $row) {
            if ($row['projet_id'] === $projectId && 'à facturer' === $row['etat'] && $row['date_prevue'] < $this->referenceDate) {
                $overdue[] = new \DateTimeImmutable($row['date_prevue']);
            }
        }
        $entries = $this->dates('reste_a_faire', 'date_saisie', $projectId, true);
        $reportWeeks = array_filter($this->table('points_hebdomadaires'), static fn(array $r): bool => 'publié' === $r['etat']);
        $reports = array_map(static fn(array $r): \DateTimeImmutable => (new \DateTimeImmutable())->setISODate((int) substr($r['semaine'], 0, 4), (int) substr($r['semaine'], 6))->setTime(0, 0), array_filter($reportWeeks, static fn(array $r): bool => $r['projet_id'] === $projectId));
        $weeks = $this->dates('temps', 'semaine_du', $projectId, true);

        return new StatusFacts($today, $overdue, [] === $entries ? null : max($entries), [] === $reports ? null : max($reports), [] === $weeks ? null : min($weeks));
    }

    /** @return list<\DateTimeImmutable> */
    private function dates(string $table, string $column, string $projectId, bool $preferEdgeCases): array
    {
        $dates = [];
        foreach ($this->table($table, $preferEdgeCases) as $row) {
            if ($row['projet_id'] === $projectId && $row[$column] <= $this->referenceDate) {
                $dates[] = new \DateTimeImmutable($row[$column]);
            }
        }

        return $dates;
    }

    /** @return array<string, string> */
    private function project(string $projectId): array
    {
        foreach ($this->table('projets', true) as $row) {
            if ($row['id'] === $projectId) {
                return $row;
            }
        }

        throw new \OutOfBoundsException($projectId);
    }

    /** @return list<ConsumedLine> */
    private function consumedLines(string $projectId): array
    {
        $profiles = array_column($this->table('collaborateurs'), 'profil', 'id');
        $lines = [];
        $seen = [];
        foreach ($this->table('temps', true) as $row) {
            // A row already known is not counted twice (docs/03, "Règles d'import").
            if (isset($seen[$row['id']])) {
                continue;
            }
            $seen[$row['id']] = true;
            if ($row['projet_id'] === $projectId && $row['semaine_du'] < $this->referenceDate) {
                $lines[] = new ConsumedLine(Ratio::fromDecimal($row['jours']), $this->dailyCostCents($profiles[$row['collaborateur_id']], $row['semaine_du']));
            }
        }

        return $lines;
    }

    private function dailyCostCents(string $profile, string $week): int
    {
        $rate = null;
        foreach ($this->table('couts_profils') as $row) {
            if ($row['profil'] === $profile && $row['valable_a_partir_du'] <= $week && (null === $rate || $row['valable_a_partir_du'] > $rate['valable_a_partir_du'])) {
                $rate = $row;
            }
        }

        return (int) round((float) ($rate['cout_journalier'] ?? throw new \OutOfBoundsException($profile)) * 100);
    }

    private function remaining(string $projectId): ?Ratio
    {
        $latest = null;
        $total = Ratio::fromInt(0);
        foreach ($this->table('reste_a_faire', true) as $row) {
            if ($row['projet_id'] !== $projectId || $row['date_saisie'] > $this->referenceDate) {
                continue;
            }
            if (null === $latest || $row['date_saisie'] > $latest) {
                $latest = $row['date_saisie'];
                $total = Ratio::fromInt(0);
            }
            if ($row['date_saisie'] === $latest) {
                $total = $total->add(Ratio::fromDecimal($row['jours']));
            }
        }

        return null === $latest ? null : $total;
    }

    private function invoicedCents(string $projectId): int
    {
        $cents = 0;
        foreach ($this->table('echeances') as $row) {
            if ($row['projet_id'] === $projectId && in_array($row['etat'], self::INVOICED_STATES, true)) {
                $cents += (int) round((float) $row['montant'] * 100);
            }
        }

        return $cents;
    }

    /**
     * @return list<array<string, string>>
     */
    private function table(string $name, bool $preferEdgeCases = false): array
    {
        $directory = $preferEdgeCases && '' !== $this->projectsDirectory ? $this->projectsDirectory : $this->directory;
        $key = $directory . '/' . $name;
        if (!isset($this->tables[$key])) {
            $this->tables[$key] = self::read($directory . '/' . $name . '.csv');
        }

        return $this->tables[$key];
    }

    /** @return list<array<string, string>> */
    private static function read(string $file): array
    {
        $handle = fopen($file, 'r') ?: throw new \RuntimeException($file);
        $header = array_map(strval(...), fgetcsv($handle, null, ';', '"', '') ?: []);
        $rows = [];
        while (false !== ($line = fgetcsv($handle, null, ';', '"', ''))) {
            $rows[] = array_combine($header, array_map(strval(...), array_pad($line, count($header), '')));
        }
        fclose($handle);

        return $rows;
    }
}
