<?php

declare(strict_types=1);

namespace App\Projet\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Read access to projects. Every method that returns several projects takes the owners whose
 * projects may be seen, as decided by the access policy: null means all, an empty list none.
 * Totals use the same filter as lists, so a total can never cover more than the list does.
 */
final readonly class ProjectReadRepository
{
    private const COLUMNS = 'id, nom, client, type, chef_de_projet_id, jours_vendus, montant_contrat, statut, prochain_jalon, date_jalon';

    public function __construct(private Connection $connection) {}

    /**
     * @param list<string>|null $ownerIds
     *
     * @return list<ProjectSummary>
     */
    public function findVisible(?array $ownerIds): array
    {
        if ([] === $ownerIds) {
            return [];
        }
        $sql = 'SELECT ' . self::COLUMNS . ' FROM projets' . $this->ownerClause($ownerIds) . ' ORDER BY id';
        $rows = $this->connection->executeQuery($sql, $this->ownerParams($ownerIds), $this->ownerTypes($ownerIds))->fetchAllAssociative();

        return array_map($this->hydrate(...), $rows);
    }

    /** Looks a project up without any visibility filter: the caller must then ask the gate. */
    public function find(string $id): ?ProjectSummary
    {
        $row = $this->connection->fetchAssociative('SELECT ' . self::COLUMNS . ' FROM projets WHERE id = ?', [$id]);

        return false === $row ? null : $this->hydrate($row);
    }

    /**
     * @param list<string>|null $ownerIds
     *
     * @return array{count: int, sold_days: float, contract_amount: float}
     */
    public function totalsVisible(?array $ownerIds): array
    {
        if ([] === $ownerIds) {
            return ['count' => 0, 'sold_days' => 0.0, 'contract_amount' => 0.0];
        }
        $sql = 'SELECT COUNT(*) AS n, COALESCE(SUM(jours_vendus), 0) AS jours, COALESCE(SUM(montant_contrat), 0) AS montant FROM projets' . $this->ownerClause($ownerIds);
        $row = $this->connection->executeQuery($sql, $this->ownerParams($ownerIds), $this->ownerTypes($ownerIds))->fetchAssociative();
        if (false === $row) {
            return ['count' => 0, 'sold_days' => 0.0, 'contract_amount' => 0.0];
        }

        return ['count' => (int) $this->text($row, 'n'), 'sold_days' => (float) $this->text($row, 'jours'), 'contract_amount' => (float) $this->text($row, 'montant')];
    }

    /**
     * @param list<string>|null $ownerIds
     *
     * @return list<string>
     */
    public function visibleIds(?array $ownerIds): array
    {
        return array_map(static fn(ProjectSummary $p): string => $p->id, $this->findVisible($ownerIds));
    }

    /** @param list<string>|null $ownerIds */
    private function ownerClause(?array $ownerIds): string
    {
        return null === $ownerIds ? '' : ' WHERE chef_de_projet_id IN (?)';
    }

    /**
     * @param list<string>|null $ownerIds
     *
     * @return list<list<string>>
     */
    private function ownerParams(?array $ownerIds): array
    {
        return null === $ownerIds ? [] : [$ownerIds];
    }

    /**
     * @param list<string>|null $ownerIds
     *
     * @return list<ArrayParameterType>
     */
    private function ownerTypes(?array $ownerIds): array
    {
        return null === $ownerIds ? [] : [ArrayParameterType::STRING];
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): ProjectSummary
    {
        return new ProjectSummary(
            $this->text($row, 'id'),
            $this->text($row, 'nom'),
            $this->text($row, 'client'),
            $this->text($row, 'type'),
            $this->text($row, 'chef_de_projet_id'),
            null === $row['jours_vendus'] ? null : (float) $this->text($row, 'jours_vendus'), // nullable since the CSV import (US-003)
            (float) $this->text($row, 'montant_contrat'),
            $this->text($row, 'statut'),
            $this->text($row, 'prochain_jalon'),
            $this->text($row, 'date_jalon'),
        );
    }

    /** @param array<string, mixed> $row */
    private function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException(sprintf('Colonne "%s" inattendue.', $key));
    }
}
