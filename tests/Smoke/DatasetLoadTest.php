<?php

declare(strict_types=1);

namespace App\Tests\Smoke;

use App\Integration\Dataset\DatasetTables;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * US-001: the fictional dataset is loaded by a dedicated command, and the row counts
 * match the CSV files. Needs the migrated test database (see README).
 */
final class DatasetLoadTest extends KernelTestCase
{
    public function testCommandLoadsEveryCsvFileWithMatchingCounts(): void
    {
        $tester = $this->runLoadCommand();

        self::assertSame(0, $tester->getStatusCode());
        foreach (DatasetTables::TABLES as $table) {
            self::assertSame(
                $this->dataLines($table),
                $this->rowCount($table),
                sprintf('Nombre de lignes de %s', $table),
            );
        }
    }

    public function testLoadingTwiceReplacesInsteadOfDuplicating(): void
    {
        $this->runLoadCommand();
        $this->runLoadCommand();

        self::assertSame(12, $this->rowCount('projets'));
        self::assertSame(28, $this->rowCount('collaborateurs'));
    }

    private function rowCount(string $table): int
    {
        $count = self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM ' . $table);
        self::assertIsNumeric($count);

        return (int) $count;
    }

    private function runLoadCommand(): CommandTester
    {
        $application = new Application(self::bootKernel());
        $tester = new CommandTester($application->find('app:dataset:load'));
        $tester->execute([]);

        return $tester;
    }

    private function dataLines(string $table): int
    {
        $lines = file(dirname(__DIR__, 2) . '/data/' . $table . '.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($lines);

        return count($lines) - 1;
    }
}
