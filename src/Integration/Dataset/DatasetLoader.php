<?php

declare(strict_types=1);

namespace App\Integration\Dataset;

use Doctrine\DBAL\Connection;

/**
 * Replaces the content of the dataset tables with the CSV files of the data directory.
 *
 * shortcut: writes straight into the tables of the other modules; the module write
 * interfaces arrive with the real importers (US-003). Reset-and-load, not an upsert.
 */
final readonly class DatasetLoader
{
    public function __construct(
        private Connection $connection,
        private CsvReader $reader,
        private string $dataDirectory,
    ) {}

    /** @return array<string, int> number of rows loaded per table */
    public function load(): array
    {
        return $this->connection->transactional(function (): array {
            $this->connection->executeStatement('TRUNCATE ' . implode(', ', DatasetTables::TABLES) . ' RESTART IDENTITY');
            $counts = [];
            foreach (DatasetTables::TABLES as $table) {
                $counts[$table] = $this->loadTable($table);
            }

            return $counts;
        });
    }

    private function loadTable(string $table): int
    {
        $count = 0;
        foreach ($this->reader->read($this->dataDirectory . '/' . $table . '.csv') as $row) {
            $this->connection->insert($table, $this->normalize($row));
            ++$count;
        }

        return $count;
    }

    /**
     * @param array<string, string> $row
     * @return array<string, string>
     */
    private function normalize(array $row): array
    {
        foreach (DatasetTables::BOOLEAN_COLUMNS as $column) {
            if (isset($row[$column])) {
                $row[$column] = $row[$column] === 'oui' ? 'true' : 'false';
            }
        }

        return $row;
    }
}
