<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Integration\Entity\Import;
use App\Integration\Import\ImportService;
use App\Integration\Import\ImportSubmission;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Shared set-up of the import tests that read findings: an empty set of tables and a way to import a CSV text. */
abstract class ImportKernelTestCase extends KernelTestCase
{
    private const array TABLES = ['anomalies', 'import_findings', 'imports', 'temps', 'projets', 'collaborateurs'];

    private string $directory;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection()->executeStatement('TRUNCATE ' . implode(', ', self::TABLES) . ' RESTART IDENTITY CASCADE');
        $this->directory = sys_get_temp_dir() . '/import-findings-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
        parent::tearDown();
    }

    /** Collaborators C01..C28 and projects P001..P012 of the fictional dataset. */
    protected function seedReferential(): void
    {
        $this->importFile('collaborateurs', 'data/collaborateurs.csv');
        $this->importFile('projets', 'data/projets.csv');
    }

    protected function importFile(string $type, string $relative): Import
    {
        return $this->service()->import(new ImportSubmission($type, dirname(__DIR__, 2) . '/' . $relative, basename($relative), 'U01', new \DateTimeImmutable()));
    }

    /** @param list<string> $lines data lines, without the header */
    protected function importTimes(array $lines): Import
    {
        return $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\n" . implode("\n", $lines) . "\n");
    }

    protected function importContent(string $type, string $content): Import
    {
        $path = $this->directory . '/' . $type . '-' . bin2hex(random_bytes(3)) . '.csv';
        file_put_contents($path, $content);

        return $this->service()->import(new ImportSubmission($type, $path, $type . '.csv', 'U01', new \DateTimeImmutable()));
    }

    protected function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    protected function rows(string $table, string $where = 'TRUE'): int
    {
        $count = $this->connection()->fetchOne("SELECT COUNT(*) FROM $table WHERE $where");
        self::assertIsNumeric($count);

        return (int) $count;
    }

    private function service(): ImportService
    {
        return self::getContainer()->get(ImportService::class);
    }
}
