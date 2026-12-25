<?php

declare(strict_types=1);

namespace App\Tests\Consistency;

use App\Pilotage\Computed;
use App\Tests\Acces\AccesWebTestCase;
use App\Tests\Pilotage\DatasetFacts;
use App\Web\Portfolio\ProjectIndicatorsService;
use App\Web\Portfolio\ProjectSheetService;
use App\Web\Portfolio\ProjectStatusService;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * TASK-035, US-010 / PRJ-02, FR-002, first milestone of FR-014: the four figures of a project are
 * the same on the screen, in the API and in data/resultats_attendus.json. If one channel drifts,
 * these tests fail.
 */
final class ProjectSheetTest extends AccesWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function projects(): iterable
    {
        foreach (array_keys(self::oracle()['projets']) as $id) {
            yield (string) $id => [(string) $id];
        }
    }

    public function testPrj02P001ShowsSoldConsumedRemainingAndLandingOfTheOracle(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/projets/P001');

        self::assertResponseIsSuccessful();
        self::assertSame(['vendu' => 320.0, 'consomme' => 214.0, 'reste' => 146.0, 'atterrissage' => 360.0], $this->screenFigures());
        $oracle = self::oracle()['projets']['P001'];
        self::assertSame([$oracle['consomme'], $oracle['reste'], $oracle['atterrissage']], [214.0, 146.0, 360.0]);
    }

    #[DataProvider('projects')]
    public function testFr014ScreenApiAndOracleGiveTheSameFiguresForEveryProject(string $id): void
    {
        $oracle = self::oracle()['projets'][$id];
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/projets/' . $id);
        $api = $this->json();
        $this->client->request('GET', '/projets/' . $id);

        self::assertResponseIsSuccessful();
        $screen = $this->screenFigures();
        $indicators = $api['indicateurs'];
        self::assertIsArray($indicators);
        self::assertIsArray($indicators['atterrissage']);
        self::assertSame(
            ['vendu' => $api['jours_vendus'], 'consomme' => $indicators['consomme'], 'reste' => $indicators['reste_a_faire'], 'atterrissage' => $indicators['atterrissage']['valeur']],
            $screen,
            "screen and API diverge for $id",
        );
        self::assertSame([$oracle['consomme'], $oracle['reste'], $oracle['atterrissage']], [$screen['consomme'], $screen['reste'], $screen['atterrissage']], "screen and oracle diverge for $id");
        self::assertSame($this->soldDaysOfTheDataset($id), $screen['vendu'], "sold days diverge for $id");
    }

    public function testFr014TheScreenFollowsTheDataAtEveryReadNothingIsStored(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->connection()->insert('reste_a_faire', ['projet_id' => 'P001', 'lot' => 'Lot de test', 'date_saisie' => '2027-01-18', 'jours' => '4', 'auteur_id' => 'C01']);
        try {
            $this->client->request('GET', '/projets/P001');
            $screen = $this->screenFigures();
            $this->client->request('GET', '/api/projets/P001');
            $api = $this->json();
        } finally {
            $this->connection()->delete('reste_a_faire', ['projet_id' => 'P001', 'lot' => 'Lot de test']);
        }

        self::assertSame(150.0, $screen['reste']);
        self::assertSame(364.0, $screen['atterrissage']);
        self::assertIsArray($api['indicateurs']);
        self::assertSame(150.0, $api['indicateurs']['reste_a_faire']);
    }

    public function testFr014TheScreenIsFedByTheSameServiceAsTheApiAndRecalculatesNothing(): void
    {
        $sheetService = new \ReflectionClass(ProjectSheetService::class);
        $dependencies = array_map(static fn(\ReflectionParameter $p): string => (string) $p->getType(), $sheetService->getConstructor()?->getParameters() ?? []);
        // The sheet reads through ProjectStatusService, which itself goes through the indicators
        // service the API uses: one chain of rights and figures for both channels.
        self::assertContains(ProjectStatusService::class, $dependencies);
        $statusDependencies = array_map(static fn(\ReflectionParameter $p): string => (string) $p->getType(), (new \ReflectionClass(ProjectStatusService::class))->getConstructor()?->getParameters() ?? []);
        self::assertContains(ProjectIndicatorsService::class, $statusDependencies);
        self::assertNotContains('App\Pilotage\ProjectCalculator', $dependencies, 'the screen never calls a formula itself');

        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/projets/P001');
        $fromService = self::getContainer()->get(ProjectIndicatorsService::class)->forProject('P001');
        self::assertInstanceOf(Computed::class, $fromService->landing);
        self::assertSame((float) $fromService->landing->value->toDecimal(2), $this->screenFigures()['atterrissage']);
    }

    /** @return array{vendu: ?float, consomme: ?float, reste: ?float, atterrissage: ?float} */
    private function screenFigures(): array
    {
        $crawler = $this->client->getCrawler();
        $figures = [];
        foreach (['vendu', 'consomme', 'reste', 'atterrissage'] as $key) {
            $node = $crawler->filter(sprintf('[data-figure="%s"] [data-figure-value]', $key));
            self::assertCount(1, $node, "figure $key is on the screen");
            $figures[$key] = $this->days($node->text());
        }

        return $figures;
    }

    /** "1 234,5 j" -> 1234.5; null when the screen shows a missing value. */
    private function days(string $text): ?float
    {
        $number = preg_replace('/[^0-9.]/', '', strtr($text, [',' => '.'])) ?? '';

        return '' === $number ? null : (float) $number;
    }

    private function soldDaysOfTheDataset(string $id): ?float
    {
        $rows = array_map(static fn(string $l): array => str_getcsv($l, ';', '"', ''), file(DatasetFacts::dataPath() . '/projets.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []);
        $header = array_map('strval', array_shift($rows) ?? []);
        foreach ($rows as $row) {
            $project = array_combine($header, $row);
            if ($project['id'] === $id) {
                return '' === $project['jours_vendus'] ? null : (float) $project['jours_vendus'];
            }
        }
        self::fail("Project $id is not in projets.csv");
    }

    /** @return array{projets: array<string, array<string, mixed>>} */
    private static function oracle(): array
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($oracle);

        /** @var array{projets: array<string, array<string, mixed>>} $oracle */
        return $oracle;
    }
}
