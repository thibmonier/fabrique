<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Integration\Entity\Import;
use App\Integration\Import\ImportService;
use App\Integration\Import\ImportSubmission;
use App\Integration\Import\InvalidImportFile;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * US-003, FR-024 / FR-025 / FR-026 (INT-04, INT-05): a CSV import is replayable, reports every
 * line and never deletes. Needs the migrated test database (see README).
 */
final class ImportTest extends KernelTestCase
{
    private const array TABLES = ['anomalies', 'import_findings', 'imports', 'temps', 'projets', 'collaborateurs'];

    private string $directory;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection()->executeStatement('TRUNCATE ' . implode(', ', self::TABLES) . ' RESTART IDENTITY CASCADE');
        $this->directory = sys_get_temp_dir() . '/import-test-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory . '/*') ?: []);
        rmdir($this->directory);
        parent::tearDown();
    }

    public function testConformingFileIsReportedAndKeepsDateAndAuthor(): void
    {
        // FR-024: the report counts lines read, created, updated and rejected; date and author are kept.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/cas-limites/projets.csv');
        $at = new \DateTimeImmutable('2026-12-24T08:05:00+00:00');

        $report = $this->service()->import(new ImportSubmission('temps', $this->root('data/cas-limites/temps.csv'), 'temps.csv', 'U09', $at));

        self::assertSame([34, 32, 0, 2], [$report->linesRead, $report->linesCreated, $report->linesUpdated, $report->linesRejected]);
        self::assertSame('U09', $report->authorId);
        self::assertEquals($at, $report->importedAt);
        self::assertSame('temps.csv', $report->fileName);
        self::assertSame(32, $this->rowCount('temps'));
    }

    public function testReplayingTheSameFileGivesTheSameStateWithoutDuplicates(): void
    {
        // FR-025 / INT-04: second import of an identical file, same table content.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/cas-limites/projets.csv');
        $this->importReference('temps', 'data/cas-limites/temps.csv');
        $before = $this->snapshot('temps');

        $replay = $this->importReference('temps', 'data/cas-limites/temps.csv');

        self::assertSame([34, 0, 32, 2], [$replay->linesRead, $replay->linesCreated, $replay->linesUpdated, $replay->linesRejected]);
        self::assertSame($before, $this->snapshot('temps'));
        self::assertSame(32, $this->rowCount('temps'));
    }

    public function testReplayUpdatesAChangedLineInsteadOfDuplicatingIt(): void
    {
        // FR-025: a known key is updated in place.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');
        $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\n");

        $report = $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;3.5;non\n");

        self::assertSame([1, 0, 1, 0], [$report->linesRead, $report->linesCreated, $report->linesUpdated, $report->linesRejected]);
        self::assertSame([['jours' => '3.50', 'valide' => false]], $this->connection()->fetchAllAssociative('SELECT jours, valide FROM temps'));
    }

    public function testLineWithInvalidDateIsRejectedWithItsNumberAndReason(): void
    {
        // FR-026: the invalid line is rejected, the others are imported.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');
        $report = $this->importContent('temps', <<<'CSV'
            id;collaborateur_id;projet_id;semaine_du;jours;valide
            T1;C09;P003;2026-07-20;5;oui
            T2;C10;P003;2026-13-45;5;oui
            T3;C11;P003;2026-07-20;0.5;oui
            CSV);

        self::assertSame([3, 2, 0, 1], [$report->linesRead, $report->linesCreated, $report->linesUpdated, $report->linesRejected]);
        self::assertSame([[3, 'Colonne « semaine_du » : date invalide « 2026-13-45 » (AAAA-MM-JJ attendu).']], $this->rejections($report));
        self::assertSame(2, $this->rowCount('temps'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidLines(): iterable
    {
        yield 'week not on a Monday (ADR-04)' => ['T2;C10;P003;2026-07-21;5;oui', 'Colonne « semaine_du » : 2026-07-21 n\'est pas un lundi (la semaine se désigne par son lundi).'];
        yield 'days not a number' => ['T2;C10;P003;2026-07-20;cinq;oui', 'Colonne « jours » : nombre invalide « cinq » (décimale avec un point attendue).'];
        yield 'days with a decimal comma' => ['T2;C10;P003;2026-07-20;0,5;oui', 'Colonne « jours » : nombre invalide « 0,5 » (décimale avec un point attendue).'];
        yield 'negative days' => ['T2;C10;P003;2026-07-20;-1;oui', 'Colonne « jours » : la valeur ne peut pas être négative.'];
        yield 'invalid flag' => ['T2;C10;P003;2026-07-20;5;peut-être', 'Colonne « valide » : « oui » ou « non » attendu, « peut-être » reçu.'];
        yield 'empty key' => [';C10;P003;2026-07-20;5;oui', 'Colonne « id » : valeur obligatoire.'];
        yield 'wrong cell count' => ['T2;C10;P003;2026-07-20;5', 'Nombre de colonnes incorrect : 6 attendues, 5 reçues.'];
        yield 'invalid UTF-8' => ["T2;C10;P003;2026-07-20;5;o\xE9", 'Encodage invalide : UTF-8 attendu.'];
    }

    #[DataProvider('invalidLines')]
    public function testEachKindOfInvalidLineIsRejectedWithAReadableReason(string $line, string $reason): void
    {
        // FR-026, ADR-04: an invalid line is a rejection, never an unhandled exception.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');

        $report = $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\n" . $line . "\n");

        self::assertSame([[3, $reason]], $this->rejections($report));
        self::assertSame(1, $report->linesCreated);
    }

    public function testExactDuplicateInTheFileIsIgnoredAndMentioned(): void
    {
        // FR-026, docs/03 cas limites: LT004 appears twice, identically.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/cas-limites/projets.csv');

        $report = $this->importReference('temps', 'data/cas-limites/temps.csv');

        self::assertContains([34, 'Doublon exact, ligne ignorée (déjà lue ligne 5).'], $this->rejections($report));
        self::assertSame(1, $this->connection()->fetchOne("SELECT COUNT(*) FROM temps WHERE id = 'LT004'"));
    }

    public function testSameKeyWithDifferentContentInTheFileIsRejected(): void
    {
        // The last occurrence must not silently win: the file is ambiguous for that key.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');

        $report = $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\nT1;C09;P003;2026-07-20;4;oui\n");

        self::assertSame([[3, 'Clé « T1 » déjà présente ligne 2 avec un contenu différent.']], $this->rejections($report));
        self::assertSame('5.00', $this->connection()->fetchOne("SELECT jours FROM temps WHERE id = 'T1'"));
    }

    public function testUnknownProjectCreatesAnAnomalyAndNoObject(): void
    {
        // docs/03: an unknown identifier creates an anomaly, never an object. LT900 targets P999.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/cas-limites/projets.csv');

        $report = $this->importReference('temps', 'data/cas-limites/temps.csv');

        self::assertContains([35, 'Projet inconnu : P999. Anomalie créée, aucun objet créé.'], $this->rejections($report));
        self::assertSame(0, $this->connection()->fetchOne("SELECT COUNT(*) FROM temps WHERE id = 'LT900'"));
        self::assertSame(0, $this->connection()->fetchOne("SELECT COUNT(*) FROM projets WHERE id = 'P999'"));
        self::assertSame([['reference_kind' => 'projet', 'identifier' => 'P999', 'row_key' => 'LT900']], $this->connection()->fetchAllAssociative('SELECT reference_kind, identifier, row_key FROM anomalies'));
    }

    public function testReplayDoesNotDuplicateTheAnomaly(): void
    {
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/cas-limites/projets.csv');
        $this->importReference('temps', 'data/cas-limites/temps.csv');
        $this->importReference('temps', 'data/cas-limites/temps.csv');

        self::assertSame(1, $this->rowCount('anomalies'));
    }

    public function testLineMissingFromTheNewFileIsReportedAndNothingIsDeleted(): void
    {
        // docs/03: a line absent from the new file is reported; an import never deletes.
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');
        $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\nT2;C10;P003;2026-07-20;5;oui\n");

        $report = $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\n");

        self::assertSame([['T2', 'La ligne « T2 » figurait au précédent import et manque à celui-ci. Elle reste en base : un import ne supprime rien.']], $this->absences($report));
        self::assertSame(2, $this->rowCount('temps'));
    }

    public function testRejectedLineStillPresentInTheFileIsNotReportedAbsent(): void
    {
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $this->importReference('projets', 'data/projets.csv');
        $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;5;oui\n");

        $report = $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours;valide\nT1;C09;P003;2026-07-20;abc;oui\n");

        self::assertSame([], $this->absences($report));
    }

    public function testFirstImportReportsNoAbsence(): void
    {
        $this->importReference('collaborateurs', 'data/collaborateurs.csv');

        self::assertSame([], $this->absences($this->importReference('projets', 'data/projets.csv')));
    }

    public function testFullFictionalDatasetCanBeImportedThroughTheModuleInterfaces(): void
    {
        $collaborators = $this->importReference('collaborateurs', 'data/collaborateurs.csv');
        $projects = $this->importReference('projets', 'data/projets.csv');
        $times = $this->importReference('temps', 'data/temps.csv');

        self::assertSame([28, 28, 0], [$collaborators->linesRead, $collaborators->linesCreated, $collaborators->linesRejected]);
        self::assertSame([12, 12, 0], [$projects->linesRead, $projects->linesCreated, $projects->linesRejected]);
        self::assertSame([526, 526, 0], [$times->linesRead, $times->linesCreated, $times->linesRejected]);
    }

    public function testProjectWithMissingSoldDaysIsImported(): void
    {
        // docs/02: L002 has no sold days, the calculation reports "non calculable".
        $report = $this->importReference('projets', 'data/cas-limites/projets.csv');

        self::assertSame(6, $report->linesCreated);
        self::assertNull($this->connection()->fetchOne("SELECT jours_vendus FROM projets WHERE id = 'L002'"));
    }

    public function testFileWithMissingColumnIsRefusedAsAWhole(): void
    {
        $this->expectException(InvalidImportFile::class);
        $this->expectExceptionMessage('Colonnes manquantes : valide.');

        $this->importContent('temps', "id;collaborateur_id;projet_id;semaine_du;jours\nT1;C09;P003;2026-07-20;5\n");
    }

    public function testUnknownImportTypeIsRefused(): void
    {
        $this->expectException(InvalidImportFile::class);
        $this->expectExceptionMessage('Type d\'import inconnu : factures.');

        $this->importContent('factures', "id\n1\n");
    }

    public function testEmptyFileIsRefused(): void
    {
        $this->expectException(InvalidImportFile::class);
        $this->expectExceptionMessage('Le fichier est vide');

        $this->importContent('temps', '');
    }

    public function testNothingIsRecordedWhenTheFileIsRefused(): void
    {
        try {
            $this->importContent('temps', "id;jours\n");
        } catch (InvalidImportFile) {
        }

        self::assertSame(0, $this->rowCount('imports'));
    }

    public function testDatabaseRefusesADuplicateOnAUniquenessKey(): void
    {
        // US-003 persistence: keys of docs/03 are constraints, not only application code.
        $row = ['id' => 'T1', 'collaborateur_id' => 'C09', 'projet_id' => 'P003', 'semaine_du' => '2026-07-20', 'jours' => '5', 'valide' => 'true'];
        $this->connection()->insert('temps', $row);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->connection()->insert('temps', $row);
    }

    private function service(): ImportService
    {
        return self::getContainer()->get(ImportService::class);
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    private function root(string $relative): string
    {
        return dirname(__DIR__, 2) . '/' . $relative;
    }

    private function importReference(string $type, string $relative): Import
    {
        return $this->service()->import(new ImportSubmission($type, $this->root($relative), basename($relative), 'U01', new \DateTimeImmutable()));
    }

    private function importContent(string $type, string $content): Import
    {
        $path = $this->directory . '/' . $type . '-' . bin2hex(random_bytes(3)) . '.csv';
        file_put_contents($path, $content);

        return $this->service()->import(new ImportSubmission($type, $path, $type . '.csv', 'U01', new \DateTimeImmutable()));
    }

    private function rowCount(string $table): int
    {
        $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM ' . $table);
        self::assertIsNumeric($count);

        return (int) $count;
    }

    /** @return list<array<string, mixed>> */
    private function snapshot(string $table): array
    {
        return $this->connection()->fetchAllAssociative('SELECT * FROM ' . $table . ' ORDER BY 1');
    }

    /** @return list<array{int, string}> */
    private function rejections(Import $import): array
    {
        return array_map(static fn($r): array => [$r->line ?? 0, $r->reason], $import->rejections());
    }

    /** @return list<array{string, string}> */
    private function absences(Import $import): array
    {
        return array_map(static fn($a): array => [$a->rowKey ?? '', $a->reason], $import->absences());
    }
}
