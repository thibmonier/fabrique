<?php

declare(strict_types=1);

namespace App\Tests\Suivi;

use App\Migrations\Version20261225100001;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * US-007: the migration of the status history is reversible, and its index serves the real read.
 * Needs the migrated test database (see README).
 */
final class StatusHistoryMigrationTest extends KernelTestCase
{
    public function testUs007DownRemovesTheTableAndUpRestoresItWithItsIndex(): void
    {
        $connection = $this->connection();
        try {
            $this->migrate($connection, 'down');
            self::assertFalse($this->tableExists($connection), 'down() must drop the table');
            $this->migrate($connection, 'up');
            self::assertTrue($this->tableExists($connection), 'up() must recreate the table');
            self::assertSame(1, $this->indexCount($connection));
        } finally {
            if (!$this->tableExists($connection)) {
                $this->migrate($connection, 'up');
            }
        }
    }

    public function testUs007TheIndexServesTheHistoryOfOneProjectInDateOrder(): void
    {
        $connection = $this->connection();
        $connection->executeStatement('SET enable_seqscan = off');
        try {
            $plan = $connection->fetchAllAssociative('EXPLAIN SELECT nouveau_statut FROM historique_statuts WHERE projet_id = ? ORDER BY calcule_le, id', ['P001']);
        } finally {
            $connection->executeStatement('RESET enable_seqscan');
        }

        self::assertStringContainsString('idx_historique_statuts_projet_date', implode("\n", array_map(static fn(array $row): string => self::firstColumn($row), $plan)));
    }

    private function migrate(Connection $connection, string $direction): void
    {
        // One instance per run: a migration accumulates its statements.
        $migration = new Version20261225100001($connection, new NullLogger());
        $schema = new Schema();
        'up' === $direction ? $migration->up($schema) : $migration->down($schema);
        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement());
        }
    }

    private function tableExists(Connection $connection): bool
    {
        return null !== $connection->fetchOne("SELECT to_regclass('historique_statuts')");
    }

    private function indexCount(Connection $connection): int
    {
        $count = $connection->fetchOne("SELECT COUNT(*) FROM pg_indexes WHERE indexname = 'idx_historique_statuts_projet_date'");
        self::assertIsNumeric($count);

        return (int) $count;
    }

    /** @param array<string, mixed> $row */
    private static function firstColumn(array $row): string
    {
        $value = reset($row);
        self::assertIsString($value);

        return $value;
    }

    private function connection(): Connection
    {
        self::bootKernel();

        return self::getContainer()->get(Connection::class);
    }
}
