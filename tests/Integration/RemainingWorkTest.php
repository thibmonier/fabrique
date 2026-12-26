<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Projet\RemainingWork\RemainingWorkConflict;
use App\Projet\RemainingWork\RemainingWorkEntry;
use App\Projet\RemainingWork\RemainingWorkWriter;
use App\Tests\Acces\AccesWebTestCase;
use App\Web\Api\Contract\OperationCatalog;
use App\Web\Api\Contract\OperationContract;
use App\Tests\Acces\RestoresRemainingWork;
use App\Tests\Pilotage\ExpectedValues;
use App\Tests\Pilotage\ReferenceResults;
use App\Web\Portfolio\RemainingWorkLine;
use App\Web\Portfolio\RemainingWorkRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-011 / PRJ-03, FR-003, FR-020: entering the remaining work of a lot, and what it does to the
 * landing, the completion margin and the status. The five scenarios of the story, through the real
 * API; every expected figure is read from data/resultats_attendus.json ("reste_a_faire"), none is
 * written here. Each test puts `reste_a_faire` back as it found it.
 */
final class RemainingWorkTest extends AccesWebTestCase
{
    use RestoresRemainingWork;

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the expected figures are those of 2027-01-18.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        $this->snapshotRemainingWork();
    }

    protected function tearDown(): void
    {
        $this->restoreRemainingWork();
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    /** Scénario : Saisie sur un lot. */
    public function testEnteringTheRemainingWorkOfALotIsStoredWithMyNameAndTheDateAndRecalculatesTheProject(): void
    {
        $expected = ReferenceResults::remainingWork('saisie_du_chef_de_projet');
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets/' . $expected->string('projet'));
        self::assertSame($expected->string('sante_avant'), $this->answer()->child('indicateurs')->child('statut_calcule')->string('statut'));

        $this->put($this->path($expected), ['jours' => $expected->float('jours'), 'valeur_precedente' => $expected->float('valeur_precedente')]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(ReferenceResults::date(), $this->answer()->string('date_saisie'));
        self::assertSame($expected->string('auteur_id'), $this->answer()->string('auteur_id'));
        $this->assertRecalculated($expected, $this->answer()->child('indicateurs'));
        // The answer is what a fresh read of the project says: one calculation, two doors.
        $this->client->request('GET', '/api/projets/' . $expected->string('projet'));
        $this->assertRecalculated($expected, $this->answer()->child('indicateurs'));
        self::assertSame([[$expected->decimal('jours'), $expected->string('auteur_id'), ReferenceResults::date()]], $this->rows($expected->string('projet'), $expected->string('lot'), ReferenceResults::date()));
    }

    /** Scénario : Historique conservé. */
    public function testSuccessiveEntriesOfALotAreAllKeptWithTheirAuthorAndDate(): void
    {
        $expected = ReferenceResults::remainingWork('historique');
        $next = $expected->child('nouvelle_saisie');
        $project = $expected->string('projet');
        $lot = $expected->string('lot');
        $this->writer()->record(RemainingWorkEntry::create($project, $lot, $next->decimal('jours'), new \DateTimeImmutable($next->string('date')), $next->string('auteur_id')), null);

        $lines = $this->lotHistory($project, $lot);

        $before = array_map(static fn(ExpectedValues $line): array => [$line->string('date'), $line->decimal('jours'), $line->string('auteur_nom')], $expected->children('avant_la_saisie'));
        self::assertSame(
            array_merge([[$next->string('date'), $next->decimal('jours'), 'Camille Roux']], $before),
            $lines,
            'every value, newest first, with its author and its date',
        );
    }

    /** Scénario : Ajustement par le directeur. */
    public function testTheDirectorsAdjustmentIsStoredAndTracedAsComingFromThem(): void
    {
        $expected = ReferenceResults::remainingWork('ajustement_du_directeur');
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/api/projets/' . $expected->string('projet'));
        self::assertSame($expected->string('sante_avant'), $this->answer()->child('indicateurs')->child('statut_calcule')->string('statut'), 'the project is green before the adjustment');

        $this->put($this->path($expected), ['jours' => $expected->float('jours'), 'valeur_precedente' => $expected->float('valeur_precedente')]);

        self::assertResponseStatusCodeSame(200);
        $this->assertRecalculated($expected, $this->answer()->child('indicateurs'));
        self::assertSame($expected->string('auteur_id'), $this->answer()->string('auteur_id'));
        $latest = $this->lotHistory($expected->string('projet'), $expected->string('lot'))[0];
        self::assertSame($expected->string('auteur_nom'), $latest[2], 'named, never an identifier');
        self::assertTrue($this->historyLine($expected->string('projet'), $expected->string('lot'))->adjustment, 'identified as the director\'s adjustment');
    }

    /** @return iterable<string, array{string}> */
    public static function refusedValues(): iterable
    {
        foreach (ReferenceResults::remainingWork('valeurs_refusees')->keys() as $name) {
            yield $name => [$name];
        }
    }

    /** Scénario : Valeur négative (et ses cousines : illisible, vide). */
    #[DataProvider('refusedValues')]
    public function testARefusedValueIsRefusedInFrenchAndThePreviousValueIsKept(string $name): void
    {
        $refused = ReferenceResults::remainingWork('valeurs_refusees')->child($name);
        $before = $this->snapshot('P001');
        $this->loginAs(self::MANAGER_C01);

        $this->put('/api/projets/P001/lots/Recette/reste-a-faire', ['jours' => $refused->string('saisie'), 'valeur_precedente' => 28]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('/erreurs/validation', $this->answer()->string('type'));
        self::assertSame($refused->string('message'), $this->answer()->children('violations')[0]->string('message'), 'French, no technical detail');
        self::assertSame($before, $this->snapshot('P001'), 'the previous value, its author and every other row are intact');
    }

    /** Scénario : Saisie concurrente — two writers who both read the stored value before either wrote. */
    public function testASecondEntryOnTheSameLotAndDayIsAConflictAndOverwritesNothing(): void
    {
        $expected = ReferenceResults::remainingWork('conflit');
        $on = new \DateTimeImmutable(ReferenceResults::date());
        $first = RemainingWorkEntry::create($expected->string('projet'), $expected->string('lot'), $expected->decimal('premiere_saisie'), $on, 'C02');
        $second = RemainingWorkEntry::create($expected->string('projet'), $expected->string('lot'), $expected->decimal('seconde_saisie'), $on, 'U09');

        $this->writer()->record($first, $expected->decimal('valeur_en_base'));
        try {
            $this->writer()->record($second, $expected->decimal('valeur_en_base'));
            self::fail('the second entry must be reported as a conflict');
        } catch (RemainingWorkConflict $conflict) {
            self::assertSame($expected->decimal('premiere_saisie'), $conflict->currentDays, 'the conflict says what is stored');
            self::assertStringContainsString('rien n\'a été écrasé', $conflict->getMessage());
        }

        self::assertSame([[$expected->decimal('premiere_saisie'), 'C02', ReferenceResults::date()]], $this->rows($expected->string('projet'), $expected->string('lot'), ReferenceResults::date()), 'the first entry is still there, with its author');
    }

    public function testTheConflictIsAnswered409WithAProblemDocumentOnTheApi(): void
    {
        $expected = ReferenceResults::remainingWork('conflit');
        $path = $this->path($expected);
        $this->loginAs(self::DIRECTOR);
        $this->put($path, ['jours' => $expected->float('premiere_saisie'), 'valeur_precedente' => $expected->float('valeur_en_base')]);
        self::assertResponseStatusCodeSame(200);

        // The same, read before the first entry was saved: the director's second window.
        $this->put($path, ['jours' => $expected->float('seconde_saisie'), 'valeur_precedente' => $expected->float('valeur_en_base')]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame('/erreurs/conflit', $this->answer()->string('type'));
        self::assertSame([[$expected->decimal('premiere_saisie'), 'U09', ReferenceResults::date()]], $this->rows($expected->string('projet'), $expected->string('lot'), ReferenceResults::date()));
    }

    public function testAnEntryTypedOverATodayValueTheAuthorSawReplacesItAndAnEntryOfAnotherDayIsAdded(): void
    {
        $this->loginAs(self::MANAGER_C02);
        $path = '/api/projets/P006/lots/Global/reste-a-faire';

        $this->put($path, ['jours' => '240,5', 'valeur_precedente' => 255]);
        self::assertResponseStatusCodeSame(200);
        $this->put($path, ['jours' => 230, 'valeur_precedente' => 240.5]);
        self::assertResponseStatusCodeSame(200);

        self::assertSame([['230.00', 'C02', ReferenceResults::date()]], $this->rows('P006', 'Global', ReferenceResults::date()), 'same day: one row, the latest');
        self::assertCount(8, $this->lotHistory('P006', 'Global'), 'the seven earlier days are still there');
    }

    /** FR-029: the example of the contract is the request it shows and the answer the API really gives to it. */
    public function testTheContractExampleIsWhatTheApiAnswers(): void
    {
        $contract = array_values(array_filter(OperationCatalog::all(), static fn(OperationContract $c): bool => 'put' === $c->method))[0];
        self::assertNotNull($contract->request);
        $this->loginAs(self::MANAGER_C01);

        $this->put('/api/projets/P001/lots/Recette/reste-a-faire', $contract->request);

        self::assertResponseStatusCodeSame(200);
        $live = $this->json();
        $example = json_decode((string) file_get_contents(__DIR__ . '/../../src/Web/Api/Contract/exemples/' . $contract->example . '.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($example, $live, 'exemples/reste-a-faire.json differs from the live answer');
    }

    private function assertRecalculated(ExpectedValues $expected, ExpectedValues $indicators): void
    {
        self::assertEqualsWithDelta($expected->float('reste_a_faire'), $indicators->float('reste_a_faire'), 0.001, 'remaining work');
        self::assertEqualsWithDelta($expected->float('atterrissage'), $indicators->child('atterrissage')->float('valeur'), 0.001, 'landing');
        self::assertEqualsWithDelta($expected->float('derive_pct'), $indicators->child('derive')->float('valeur'), 0.001, 'drift');
        self::assertEqualsWithDelta($expected->float('marge_terminaison_pct'), $indicators->child('marge_terminaison')->float('valeur'), 0.001, 'completion margin');
        self::assertSame($expected->string('sante'), $indicators->child('statut_calcule')->string('statut'), 'status');
    }

    private function answer(): ExpectedValues
    {
        return new ExpectedValues($this->json());
    }

    private function path(ExpectedValues $scenario): string
    {
        return '/api/projets/' . $scenario->string('projet') . '/lots/' . $scenario->string('lot') . '/reste-a-faire';
    }

    /** @param array<string, mixed> $body */
    private function put(string $path, array $body): void
    {
        $this->client->request('PUT', $path, [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    /** @return list<array{string, string, string}> jours, author id, date of what the lot holds for a day */
    private function rows(string $project, string $lot, string $day): array
    {
        $rows = $this->connection()->fetchAllAssociative('SELECT jours, auteur_id, date_saisie FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$project, $lot, $day]);

        return array_map(static fn(array $row): array => [self::text($row['jours']), self::text($row['auteur_id']), self::text($row['date_saisie'])], $rows);
    }

    /** @return list<array<string, mixed>> every row of a project, to compare "before" and "after" a refusal */
    private function snapshot(string $project): array
    {
        return $this->connection()->fetchAllAssociative('SELECT * FROM reste_a_faire WHERE projet_id = ? ORDER BY lot, date_saisie', [$project]);
    }

    /** @return list<array{string, string, string}> date, days, author name, newest first */
    private function lotHistory(string $project, string $lot): array
    {
        $lines = [];
        foreach ($this->history()->history($project) as $history) {
            if ($history->name === $lot) {
                foreach ($history->lines as $line) {
                    $lines[] = [$line->on->format('Y-m-d'), $line->days, $line->author];
                }
            }
        }

        return $lines;
    }

    private function historyLine(string $project, string $lot): RemainingWorkLine
    {
        foreach ($this->history()->history($project) as $history) {
            if ($history->name === $lot) {
                return $history->lines[0];
            }
        }
        self::fail("no history for $lot");
    }

    private function writer(): RemainingWorkWriter
    {
        return self::getContainer()->get(RemainingWorkWriter::class);
    }

    private function history(): RemainingWorkRepository
    {
        return self::getContainer()->get(RemainingWorkRepository::class);
    }
}
