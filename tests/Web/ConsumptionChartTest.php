<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-036 / FR-002, NFR-016, NFR-017: the cumulative consumption of a project against what was sold,
 * and its landing, drawn by the server (TASK-109). Series are checked by the values they draw,
 * measured on the SVG, never by the presence of an <svg>.
 *
 * Expected values are written by hand from data/temps.csv and data/reste_a_faire.csv (project P001,
 * "weeks started before the date", the latest remaining-work entry up to the date, all lots); their
 * last point is the `projets.P001` entry of data/resultats_attendus.json.
 */
final class ConsumptionChartTest extends AccesWebTestCase
{
    /** Consumed days of the weeks started before each date, from the first week with time entered. */
    private const CONSUMED = [
        '2026-09-21' => 0, '2026-09-28' => 6, '2026-10-05' => 12, '2026-10-12' => 18, '2026-10-19' => 32, '2026-10-26' => 46,
        '2026-11-02' => 62, '2026-11-09' => 78, '2026-11-16' => 93, '2026-11-23' => 108, '2026-11-30' => 123, '2026-12-07' => 138,
        '2026-12-14' => 152, '2026-12-21' => 166, '2026-12-28' => 177, '2027-01-04' => 188, '2027-01-11' => 201, '2027-01-18' => 214,
    ];

    /** Landing = consumed + remaining work entered up to that date; nothing before the first entry (2026-11-30). */
    private const LANDING = [
        '2026-11-30' => 320, '2026-12-07' => 322, '2026-12-14' => 326, '2026-12-21' => 331,
        '2026-12-28' => 338, '2027-01-04' => 344, '2027-01-11' => 352, '2027-01-18' => 360,
    ];

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; this dataset's horizon is 2027-01-18.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
    }

    protected function tearDown(): void
    {
        if ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    /** Scénario : La consommation cumulée face au vendu. */
    public function testTheConsumedSeriesDrawsTheCumulativeDaysOfEachDate(): void
    {
        $svg = $this->chart();

        self::assertSame(array_map(floatval(...), array_values(self::CONSUMED)), ChartReader::seriesValues($svg, 'consomme'));
    }

    /** Scénario : La consommation cumulée face au vendu. */
    public function testTheLandingSeriesDrawsConsumedPlusRemainingFromTheFirstRemainingEntry(): void
    {
        $svg = $this->chart();

        self::assertSame(array_map(floatval(...), array_values(self::LANDING)), ChartReader::seriesValues($svg, 'atterrissage'));
    }

    /** Scénario : La consommation cumulée face au vendu (sa ligne de référence porte le budget vendu). */
    public function testTheReferenceLineCarriesTheSoldDays(): void
    {
        $svg = $this->chart();

        $line = $svg->filter('line[data-series="vendu"]');
        self::assertCount(1, $line);
        self::assertSame(320.0, round(ChartReader::valueAt($svg, self::number($line->attr('y1'))), 1));
        self::assertSame($line->attr('y1'), $line->attr('y2'), 'La ligne du vendu est horizontale.');
    }

    /** The last points are the oracle's: consumed 214, landing 360, sold 320 (data/resultats_attendus.json). */
    public function testTheLastPointsAreTheOraclesFigures(): void
    {
        $expected = $this->oracle()['projets']['P001'];
        $svg = $this->chart();

        self::assertSame($expected['consomme'], ChartReader::seriesValues($svg, 'consomme')[17]);
        self::assertSame($expected['atterrissage'], ChartReader::seriesValues($svg, 'atterrissage')[7]);
        self::assertSame(214.0, $expected['consomme']);
    }

    /** The "today" marker follows the injected reference date: the last Monday plotted, never the clock. */
    public function testTheTodayMarkerStandsOnTheReferenceDateNotOnTheClock(): void
    {
        $svg = $this->chart();

        $marker = $svg->filter('line[data-marker="aujourdhui"]');
        self::assertCount(1, $marker);
        self::assertSame('2027-01-18', $marker->attr('data-date'));
        $last = ChartReader::vertices((string) $svg->filter('path[data-series="consomme"]')->attr('d'));
        self::assertEqualsWithDelta($last[17][0], self::number($marker->attr('x1')), 0.1, 'Le repère passe par le dernier point du consommé.');
    }

    /** Scénario : La consommation cumulée face au vendu (son titre énonce un constat). */
    public function testTheTitleStatesTheFindingFromTheCalculation(): void
    {
        $card = $this->card();

        self::assertSame('L’atterrissage dépasse le vendu depuis décembre', trim($card->filter('h2')->text()));
    }

    /** Scénario : Jamais une image seule (le lecteur d'écran entend le constat). */
    public function testTheImageStatesTheFindingToAScreenReader(): void
    {
        $svg = $this->chart();

        self::assertSame('img', $svg->attr('role'));
        $label = ChartReader::plain((string) $svg->attr('aria-label'));
        self::assertStringContainsString('L’atterrissage dépasse le vendu depuis décembre', $label);
        foreach (['214', '360', '320'] as $figure) {
            self::assertStringContainsString($figure, $label);
        }
    }

    /** Scénario : Jamais une image seule (les mêmes chiffres restent lisibles hors du graphique). */
    public function testTheSameFiguresStayReadableOutsideTheDrawing(): void
    {
        $rows = $this->card()->filter('table[data-chart-data] tbody tr');

        self::assertCount(count(self::CONSUMED), $rows);
        $byDate = [];
        foreach ($rows as $row) {
            \assert($row instanceof \DOMElement);
            $cells = (new Crawler($row))->filter('td');
            $byDate[$row->getAttribute('data-date')] = [ChartReader::plain($cells->eq(0)->text()), ChartReader::plain($cells->eq(1)->text())];
        }
        foreach (self::CONSUMED as $date => $days) {
            self::assertSame((string) $days, $byDate[$date][0], "Consommé du $date");
            self::assertSame(isset(self::LANDING[$date]) ? (string) self::LANDING[$date] : '—', $byDate[$date][1], "Atterrissage du $date");
        }
    }

    /** Scénario : Aucune semaine consommée. */
    public function testWithoutAnyConsumedWeekThereIsNoChartButASentenceSayingWhatWillShowIt(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM temps WHERE projet_id = 'P001'");

        $crawler = $this->client->request('GET', '/projets/P001');

        self::assertResponseIsSuccessful();
        $card = $crawler->filter('[data-chart="consommation"]');
        self::assertCount(1, $card, 'La carte reste, avec sa phrase.');
        self::assertCount(0, $card->filter('svg'), 'Aucun graphique sans semaine consommée.');
        self::assertStringContainsString('dès la première semaine de temps saisi', ChartReader::plain($card->text()));
    }

    private function card(): Crawler
    {
        $this->loginAs(self::MANAGER_C01);
        $card = $this->client->request('GET', '/projets/P001')->filter('[data-chart="consommation"]');
        self::assertCount(1, $card, 'La fiche porte la carte du graphique de consommation.');

        return $card;
    }

    private function chart(): Crawler
    {
        $svg = $this->card()->filter('svg[data-chart-svg]');
        self::assertCount(1, $svg, 'La carte porte un seul graphique.');

        return $svg;
    }

    private static function number(mixed $value): float
    {
        self::assertIsNumeric($value);

        return (float) $value;
    }

    /** @return array{projets: array{P001: array{consomme: float, atterrissage: float}}} */
    private function oracle(): array
    {
        $json = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/data/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        $projects = $json['projets'] ?? null;
        self::assertIsArray($projects);
        $p001 = $projects['P001'] ?? null;
        self::assertIsArray($p001);

        return ['projets' => ['P001' => ['consomme' => self::number($p001['consomme'] ?? null), 'atterrissage' => self::number($p001['atterrissage'] ?? null)]]];
    }
}
