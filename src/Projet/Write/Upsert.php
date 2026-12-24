<?php

declare(strict_types=1);

namespace App\Projet\Write;

use Doctrine\DBAL\Connection;

/**
 * Inserts a row or updates the one holding the same uniqueness key, in a single statement.
 *
 * Replayability (FR-025) rests on the database constraint: no read-then-write in the application.
 * Table and column names come from the writers' constants, never from user input.
 */
final class Upsert
{
    /**
     * @param list<string> $keyColumns
     * @param array<string, string|null> $values column => value, the key columns included
     */
    public static function run(Connection $connection, string $table, array $keyColumns, array $values): WriteOutcome
    {
        $quote = $connection->quoteSingleIdentifier(...);
        $columns = array_keys($values);
        $updates = array_map(
            static fn(string $column): string => $quote($column) . ' = EXCLUDED.' . $quote($column),
            array_values(array_diff($columns, $keyColumns)),
        );

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) ON CONFLICT (%s) DO UPDATE SET %s RETURNING (xmax = 0) AS created',
            $quote($table),
            implode(', ', array_map($quote, $columns)),
            implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns)),
            implode(', ', array_map($quote, $keyColumns)),
            implode(', ', $updates),
        );

        // xmax is 0 on a freshly inserted row version and set on an updated one (PostgreSQL).
        return $connection->fetchOne($sql, $values) === true ? WriteOutcome::Created : WriteOutcome::Updated;
    }
}
