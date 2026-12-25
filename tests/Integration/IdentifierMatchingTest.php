<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Integration\Import\FindingType;
use App\Integration\Import\IdentifierMatcher;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-004, FR-023 (INT-01), TASK-048: how an identifier of a file is matched with the referential.
 * Exact first, then trimmed and upper-cased, and a match by normalization is said, never silent.
 * Anything else is an anomaly, never a new object (docs/03). Needs the migrated test database.
 */
final class IdentifierMatchingTest extends ImportKernelTestCase
{
    /** @return iterable<string, array{string, string, ?string}> */
    public static function projectIdentifiers(): iterable
    {
        yield 'exact' => ['P003', 'P003', 'P003'];
        yield 'lower case' => ['p003', 'P003', 'P003'];
        yield 'spaces around' => ['  P003 ', 'P003', 'P003'];
        yield 'non-breaking space around' => ["\u{00A0}P003\u{00A0}", 'P003', 'P003'];
        yield 'both' => [' p003', 'P003', 'P003'];
        yield 'space inside is not guessed away' => ['P 003', 'P003', null];
        yield 'a missing zero is not guessed' => ['P03', 'P003', null];
        yield 'unknown' => ['P099', 'P003', null];
    }

    #[DataProvider('projectIdentifiers')]
    public function testAProjectIdentifierIsMatchedByTheDocumentedRule(string $raw, string $known, ?string $expected): void
    {
        $this->seedReferential();

        self::assertSame($expected, $this->matcher()->match('projet', $raw), sprintf('« %s » against %s', $raw, $known));
    }

    public function testACollaboratorIsMatchedLikeAProjectAndNotAgainstTheProjects(): void
    {
        $this->seedReferential();

        self::assertSame('C09', $this->matcher()->match('collaborateur', ' c09 '));
        self::assertNull($this->matcher()->match('collaborateur', 'P003'), 'a project is not a person');
        self::assertNull($this->matcher()->match('projet', 'C09'), 'a person is not a project');
    }

    public function testAnExactIdentifierWinsOverANormalizedOne(): void
    {
        // Two referentials entries that differ only by case: the file's own spelling is kept.
        $this->seedReferential();
        $this->importContent('projets', "id;nom;client;type;chef_de_projet_id;jours_vendus;montant_contrat;statut;prochain_jalon;date_jalon\np003;Copie en minuscules;Client fictif;Forfait;C01;10;1000;actif;Jalon;2027-02-05\n");

        self::assertSame('p003', $this->matcher()->match('projet', 'p003'));
        self::assertSame('P003', $this->matcher()->match('projet', ' P003'));
    }

    public function testAnIdentifierMatchedByNormalizationImportsTheLineOnTheKnownProjectAndSaysSo(): void
    {
        $this->seedReferential();

        $import = $this->importTimes(['T1; c09 ;p003;2026-07-20;5;oui']);

        self::assertSame([1, 1, 0], [$import->linesRead, $import->linesCreated, $import->linesRejected]);
        self::assertSame([['collaborateur_id' => 'C09', 'projet_id' => 'P003']], $this->connection()->fetchAllAssociative('SELECT collaborateur_id, projet_id FROM temps'));
        self::assertSame(0, $this->rows('projets', "id = 'p003'"), 'no object is created for the spelling of the file');
        $findings = $import->findings();
        self::assertSame([FindingType::NormalizedIdentifier, FindingType::NormalizedIdentifier], array_map(static fn($f): FindingType => $f->type, $findings));
        self::assertStringContainsString('« p003 »', $findings[1]->message);
        self::assertStringContainsString('P003', $findings[1]->message);
    }

    public function testAnExactIdentifierProducesNoFinding(): void
    {
        $this->seedReferential();

        self::assertSame([], $this->importTimes(['T1;C09;P003;2026-07-20;5;oui'])->findings());
    }

    public function testAnUnknownProjectIsAnAnomalyAndNeverAnObject(): void
    {
        $this->seedReferential();

        $import = $this->importTimes(['T1;C09;P099;2026-07-20;5;oui']);

        self::assertSame([1, 0, 1], [$import->linesRead, $import->linesCreated, $import->linesRejected]);
        self::assertSame(0, $this->rows('projets', "id ILIKE 'P099'"));
        self::assertSame(0, $this->rows('temps'));
        self::assertSame([['projet', 'P099', 'T1']], array_map(array_values(...), $this->connection()->fetchAllAssociative('SELECT reference_kind, identifier, row_key FROM anomalies')));
    }

    public function testAnUnknownCollaboratorIsAnAnomalyOfItsOwnKind(): void
    {
        $this->seedReferential();

        $import = $this->importTimes(['T1;C99;P003;2026-07-20;5;oui']);

        self::assertSame(1, $import->linesRejected);
        self::assertSame([['collaborateur', 'C99']], array_map(array_values(...), $this->connection()->fetchAllAssociative('SELECT reference_kind, identifier FROM anomalies')));
    }

    public function testTheAnomalyOfAnUnknownIdentifierIsTheSameWhateverItsSpelling(): void
    {
        $this->seedReferential();

        $this->importTimes(['T1;C09;p099;2026-07-20;5;oui']);

        self::assertSame('P099', $this->connection()->fetchOne('SELECT identifier FROM anomalies'), 'the anomaly names the normalized identifier, the one a correspondence will be declared on');
    }

    public function testAnEmptyIdentifierIsARejectedLineAndNotAnAnomaly(): void
    {
        $this->seedReferential();

        $import = $this->importTimes(['T1;C09;;2026-07-20;5;oui']);

        self::assertSame(1, $import->linesRejected);
        self::assertSame(0, $this->rows('anomalies'), 'nothing is unknown: the cell is empty');
        self::assertSame([FindingType::InvalidLine], array_map(static fn($f): FindingType => $f->type, $import->findings()));
    }

    public function testReplayingAFileDoesNotDuplicateAnythingNorChangeTheCountOfAnomalies(): void
    {
        $this->seedReferential();
        $lines = ['T1; c09 ;p003;2026-07-20;5;oui', 'T2;C09;P099;2026-07-20;5;oui', 'T3;C99;P003;2026-07-20;5;oui'];

        $first = $this->importTimes($lines);
        $anomaliesAfterFirst = $this->rows('anomalies');
        $replay = $this->importTimes($lines);

        self::assertSame(2, $anomaliesAfterFirst);
        self::assertSame($anomaliesAfterFirst, $this->rows('anomalies'));
        self::assertSame(1, $this->rows('temps'), 'one line was matched, and it is not duplicated');
        self::assertSame([3, 1, 0, 2], [$first->linesRead, $first->linesCreated, $first->linesUpdated, $first->linesRejected]);
        self::assertSame([3, 0, 1, 2], [$replay->linesRead, $replay->linesCreated, $replay->linesUpdated, $replay->linesRejected]);
        self::assertSame($this->summary($first), $this->summary($replay));
    }

    /** @return list<array{string, ?int, string}> */
    private function summary(\App\Integration\Entity\Import $import): array
    {
        return array_map(static fn($f): array => [$f->type->value, $f->line, $f->message], $import->findings());
    }

    private function matcher(): IdentifierMatcher
    {
        return self::getContainer()->get(IdentifierMatcher::class);
    }
}
