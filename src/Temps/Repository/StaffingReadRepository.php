<?php

declare(strict_types=1);

namespace App\Temps\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Read access to what is planned: assignments, needs and absences. Every method takes the ids it
 * may read and reads nothing else, so the scope is applied in the query, never on the result. An
 * empty list reads nothing. Absences are asked for people already found on a visible team: nobody
 * else's absence is reachable from here.
 */
final readonly class StaffingReadRepository
{
    public function __construct(private Connection $connection) {}

    /**
     * @param list<string> $projectIds
     *
     * @return list<StaffingAssignment>
     */
    public function assignments(array $projectIds, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        if ([] === $projectIds) {
            return [];
        }
        $rows = $this->connection->executeQuery(
            'SELECT a.collaborateur_id, c.nom, c.profil, a.projet_id, a.semaine_du, a.jours, a.statut'
            . ' FROM affectations a JOIN collaborateurs c ON c.id = a.collaborateur_id'
            . ' WHERE a.projet_id IN (?) AND a.semaine_du BETWEEN ? AND ?'
            . ' ORDER BY c.nom, a.collaborateur_id, a.semaine_du',
            [$projectIds, $from->format('Y-m-d'), $to->format('Y-m-d')],
            [ArrayParameterType::STRING],
        )->fetchAllAssociative();

        return array_map(fn(array $r): StaffingAssignment => new StaffingAssignment(
            $this->text($r, 'collaborateur_id'),
            $this->text($r, 'nom'),
            $this->text($r, 'profil'),
            $this->text($r, 'projet_id'),
            $this->text($r, 'semaine_du'),
            $this->text($r, 'jours'),
            $this->text($r, 'statut'),
        ), $rows);
    }

    /**
     * @param list<string> $projectIds
     *
     * @return list<StaffingNeed>
     */
    public function needs(array $projectIds, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        if ([] === $projectIds) {
            return [];
        }
        $rows = $this->connection->executeQuery(
            'SELECT projet_id, semaine_du, profil, jours FROM besoins WHERE projet_id IN (?) AND semaine_du BETWEEN ? AND ? ORDER BY projet_id, semaine_du, profil',
            [$projectIds, $from->format('Y-m-d'), $to->format('Y-m-d')],
            [ArrayParameterType::STRING],
        )->fetchAllAssociative();

        return array_map(fn(array $r): StaffingNeed => new StaffingNeed($this->text($r, 'projet_id'), $this->text($r, 'semaine_du'), $this->text($r, 'profil'), $this->text($r, 'jours')), $rows);
    }

    /**
     * @param list<string> $collaboratorIds people of the visible teams
     *
     * @return list<StaffingAbsence>
     */
    public function absences(array $collaboratorIds, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        if ([] === $collaboratorIds) {
            return [];
        }
        $rows = $this->connection->executeQuery(
            'SELECT collaborateur_id, semaine_du, jours FROM absences WHERE collaborateur_id IN (?) AND semaine_du BETWEEN ? AND ? ORDER BY collaborateur_id, semaine_du',
            [$collaboratorIds, $from->format('Y-m-d'), $to->format('Y-m-d')],
            [ArrayParameterType::STRING],
        )->fetchAllAssociative();

        return array_map(fn(array $r): StaffingAbsence => new StaffingAbsence($this->text($r, 'collaborateur_id'), $this->text($r, 'semaine_du'), $this->text($r, 'jours')), $rows);
    }

    /** @param array<string, mixed> $row */
    private function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException(sprintf('Colonne "%s" inattendue.', $key));
    }
}
