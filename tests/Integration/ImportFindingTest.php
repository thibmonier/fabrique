<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Integration\Import\Finding;
use App\Integration\Import\FindingLevel;
use App\Integration\Import\FindingType;
use App\Integration\Import\InvalidImportFile;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-004, FR-023 / FR-026, TASK-048 / TASK-050: every kind of anomaly of docs/03 has a type, a level,
 * a line or a key, and a French message that names the data to correct. Needs the migrated test database.
 */
final class ImportFindingTest extends ImportKernelTestCase
{
    /** @return iterable<string, array{FindingType, FindingLevel}> */
    public static function levels(): iterable
    {
        yield 'unknown identifier' => [FindingType::UnknownReference, FindingLevel::Blocking];
        yield 'invalid line' => [FindingType::InvalidLine, FindingLevel::Blocking];
        yield 'key met twice with different content' => [FindingType::KeyConflict, FindingLevel::Blocking];
        yield 'exact duplicate' => [FindingType::ExactDuplicate, FindingLevel::Tolerated];
        yield 'line missing from the new file' => [FindingType::AbsentLine, FindingLevel::Tolerated];
        yield 'identifier matched by normalization' => [FindingType::NormalizedIdentifier, FindingLevel::Tolerated];
    }

    #[DataProvider('levels')]
    public function testEachTypeHasTheLevelThatTellsWhetherTheLinePasses(FindingType $type, FindingLevel $level): void
    {
        self::assertSame($level, (new Finding($type, 1, null, 'message'))->level());
    }

    /** @return iterable<string, array{list<string>, FindingType, ?int, string}> */
    public static function typesOfDocs03(): iterable
    {
        $good = 'T1;C09;P003;2026-07-20;5;oui';
        yield 'unknown project' => [[$good, 'T2;C10;P099;2026-07-20;5;oui'], FindingType::UnknownReference, 3, 'P099'];
        yield 'unknown collaborator' => [[$good, 'T2;C99;P003;2026-07-20;5;oui'], FindingType::UnknownReference, 3, 'C99'];
        yield 'exact duplicate' => [[$good, $good], FindingType::ExactDuplicate, 3, 'ligne 2'];
        yield 'key conflict' => [[$good, 'T1;C09;P003;2026-07-20;4;oui'], FindingType::KeyConflict, 3, 'T1'];
        yield 'invalid date' => [[$good, 'T2;C10;P003;2026-13-45;5;oui'], FindingType::InvalidLine, 3, '2026-13-45'];
        yield 'invalid number' => [[$good, 'T2;C10;P003;2026-07-20;cinq;oui'], FindingType::InvalidLine, 3, 'cinq'];
        yield 'wrong cell count' => [[$good, 'T2;C10;P003'], FindingType::InvalidLine, 3, '6 attendues'];
    }

    /**
     * @param list<string> $lines
     */
    #[DataProvider('typesOfDocs03')]
    public function testEachAnomalyCarriesItsTypeItsLineAndAMessageThatNamesTheDataInCause(array $lines, FindingType $type, ?int $line, string $named): void
    {
        $this->seedReferential();

        $findings = $this->importTimes($lines)->findings();

        self::assertCount(1, $findings);
        self::assertSame($type, $findings[0]->type);
        self::assertSame($line, $findings[0]->line);
        self::assertStringContainsString($named, $findings[0]->message, 'the message says what to correct, not only where');
        self::assertDoesNotMatchRegularExpression('/^Ligne \d+ (invalide|en erreur)\.?$/u', $findings[0]->message);
    }

    public function testALineMissingFromTheNewFileIsAnAnomalyOfTheKeyNotOfALine(): void
    {
        $this->seedReferential();
        $this->importTimes(['T1;C09;P003;2026-07-20;5;oui', 'T2;C10;P003;2026-07-20;5;oui']);

        $findings = $this->importTimes(['T1;C09;P003;2026-07-20;5;oui'])->findings();

        self::assertCount(1, $findings);
        self::assertSame(FindingType::AbsentLine, $findings[0]->type);
        self::assertNull($findings[0]->line);
        self::assertSame('T2', $findings[0]->key);
        self::assertStringContainsString('T2', $findings[0]->message);
        self::assertSame(FindingLevel::Tolerated, $findings[0]->level());
        self::assertSame(2, $this->rows('temps'), 'nothing is deleted');
    }

    public function testAFilePartiallyAcceptedImportsTheGoodLinesAndListsEachBadOneWithItsLevel(): void
    {
        $this->seedReferential();

        $import = $this->importTimes([
            'T1;C09;P003;2026-07-20;5;oui',
            'T2;C10;P099;2026-07-20;5;oui',
            'T1;C09;P003;2026-07-20;5;oui',
            'T3;C11;P003;2026-07-20;abc;oui',
        ]);

        self::assertSame([4, 1, 0, 3], [$import->linesRead, $import->linesCreated, $import->linesUpdated, $import->linesRejected]);
        self::assertSame(1, $this->rows('temps'));
        self::assertSame(
            [[3, FindingType::UnknownReference, FindingLevel::Blocking], [4, FindingType::ExactDuplicate, FindingLevel::Tolerated], [5, FindingType::InvalidLine, FindingLevel::Blocking]],
            array_map(static fn(Finding $f): array => [$f->line, $f->type, $f->level()], $import->findings()),
        );
    }

    public function testAFileEntirelyRejectedRecordsNothingAndSaysWhichColumnsAreMissing(): void
    {
        $this->seedReferential();
        $before = $this->rows('imports');

        try {
            $this->importContent('temps', "id;jours\nT1;5\n");
            self::fail('a file without its columns must be refused as a whole');
        } catch (InvalidImportFile $refused) {
            self::assertStringContainsString('collaborateur_id', $refused->getMessage());
            self::assertStringContainsString('projet_id', $refused->getMessage());
        }

        self::assertSame($before, $this->rows('imports'));
        self::assertSame(0, $this->rows('temps'));
        self::assertSame(0, $this->rows('import_findings'));
    }

    public function testAFileWhoseEveryLineIsRejectedIsStillAnImportWithAllItsFindings(): void
    {
        $this->seedReferential();

        $import = $this->importTimes(['T1;C09;P098;2026-07-20;5;oui', 'T2;C10;P099;2026-07-20;5;oui']);

        self::assertSame([2, 0, 0, 2], [$import->linesRead, $import->linesCreated, $import->linesUpdated, $import->linesRejected]);
        self::assertCount(2, $import->findings());
        self::assertSame(0, $this->rows('temps'));
    }

    public function testFindingsSurviveTheDatabaseWithTheirTypeAndKey(): void
    {
        $this->seedReferential();
        $this->importTimes(['T1;C09;P003;2026-07-20;5;oui', 'T2;C10;P003;2026-07-20;5;oui']);
        $import = $this->importTimes(['T1;C09;P003;2026-07-20;5;oui', 'T3;C11;P099;2026-07-20;5;oui']);
        self::getContainer()->get('doctrine')->getManager()->clear();

        $reloaded = self::getContainer()->get('doctrine')->getManager()->find(\App\Integration\Entity\Import::class, $import->id);

        self::assertNotNull($reloaded);
        self::assertSame(
            [[FindingType::UnknownReference, 3, null], [FindingType::AbsentLine, null, 'T2']],
            array_map(static fn(Finding $f): array => [$f->type, $f->line, $f->key], $reloaded->findings()),
        );
    }

    public function testReplayingAFileDoesNotChangeItsFindingsNorTheCountOfAnomalies(): void
    {
        $this->seedReferential();
        $lines = ['T1;C09;P003;2026-07-20;5;oui', 'T2;C10;P099;2026-07-20;5;oui', 'T1;C09;P003;2026-07-20;5;oui', 'T3;C11;P003;2026-07-20;abc;oui'];

        $first = $this->importTimes($lines);
        $anomalies = $this->rows('anomalies');
        $replay = $this->importTimes($lines);

        self::assertSame($anomalies, $this->rows('anomalies'));
        self::assertSame(1, $anomalies);
        self::assertSame(
            array_map(static fn(Finding $f): array => [$f->type, $f->line, $f->key, $f->message], $first->findings()),
            array_map(static fn(Finding $f): array => [$f->type, $f->line, $f->key, $f->message], $replay->findings()),
        );
    }
}
