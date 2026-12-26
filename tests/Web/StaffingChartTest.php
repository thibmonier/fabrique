<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-036 / FR-006, NFR-007, NFR-017 (TASK-112): the firm, provisional and needed days of a project over
 * eight weeks, drawn by the server. Expected values are the `staffing.huit_semaines` key of
 * data/resultats_attendus.json, written by hand (ExpectedStaffing). Bars are measured on the SVG: a bar
 * drawn at the wrong height fails here even when its label is right.
 */
final class StaffingChartTest extends AccesWebTestCase
{
    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the dataset's staffing starts on 2027-01-18.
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

    /** Scénario : Le staffing par semaine (huit semaines, ferme / provisoire / besoin). */
    public function testEachOfTheEightWeeksDrawsItsFirmProvisionalAndNeededDays(): void
    {
        $svg = $this->chart();

        $weeks = ExpectedStaffing::weeks();
        self::assertCount(8, $weeks);
        self::assertCount(8, $svg->filter('g[data-week]'));
        foreach ($weeks as $week) {
            $expected = ExpectedStaffing::week('P001', $week);
            $group = $svg->filter(sprintf('g[data-week="%s"]', $week));
            self::assertSame($expected['ferme'], $this->bar($svg, $group, 'ferme'), "Ferme, semaine du $week");
            self::assertSame($expected['provisoire'], $this->bar($svg, $group, 'provisoire'), "Provisoire, semaine du $week");
            self::assertSame($expected['besoin'], $this->need($svg, $group), "Besoin, semaine du $week");
        }
    }

    /** Scénario : Le staffing par semaine — the provisional days sit on top of the firm ones. */
    public function testTheProvisionalBarIsStackedOnTheFirmBar(): void
    {
        $svg = $this->chart();

        $group = $svg->filter('g[data-week="2027-02-15"]');
        $firm = $group->filter('rect[data-series="ferme"]');
        $provisional = $group->filter('rect[data-series="provisoire"]');
        // The mockup leaves two pixels between the two bars of a stack so that they read as two.
        $gap = (float) $firm->attr('y') - ((float) $provisional->attr('y') + (float) $provisional->attr('height'));
        self::assertGreaterThanOrEqual(0.0, $gap, 'Le provisoire ne chevauche pas le ferme.');
        self::assertLessThanOrEqual(2.5, $gap, 'Le provisoire repose sur le ferme.');
    }

    /** TASK-114: the need differs from the assignments by its shape, not by its colour alone. */
    public function testTheNeedIsALineWhileTheAssignmentsAreBars(): void
    {
        $svg = $this->chart();

        self::assertCount(8, $svg->filter('line[data-series="besoin"]'));
        self::assertCount(0, $svg->filter('rect[data-series="besoin"]'));
        self::assertGreaterThan(0, $svg->filter('rect[data-series="ferme"]')->count());
    }

    /** Scénario : Le staffing par semaine (sa légende nomme les trois séries). */
    public function testTheLegendNamesTheThreeSeriesInFull(): void
    {
        $legend = $this->card()->filter('[data-legend] li');

        self::assertSame(['Ferme', 'Provisoire', 'Besoin'], array_map(static fn(string $t): string => trim($t), $legend->each(static fn(Crawler $li): string => $li->text())));
    }

    /** Scénario : Le staffing par semaine (titre : un constat chiffré par le calcul). */
    public function testTheTitleStatesTheUncoveredNeedOfTheEightWeeks(): void
    {
        $total = 0.0;
        foreach (ExpectedStaffing::weeks() as $week) {
            $total += ExpectedStaffing::week('P001', $week)['non_couvert'];
        }
        self::assertSame(30.0, $total, 'Le jeu fictif manque 30 jours de staffing sur 8 semaines (oracle).');

        self::assertSame('Il manque ' . ExpectedStaffing::days($total) . ' jours de staffing sur 8 semaines', trim($this->card()->filter('h2')->text()));
    }

    /** TASK-114: the week headings are "S3", with no padding zero. */
    public function testTheWeeksAreHeadedS3ToS10WithoutPaddingZero(): void
    {
        $labels = $this->chart()->filter('text[data-week-label]')->each(static fn(Crawler $t): string => trim($t->text()));

        self::assertSame(['S3', 'S4', 'S5', 'S6', 'S7', 'S8', 'S9', 'S10'], $labels);
    }

    /** Scénario : Jamais une image seule. */
    public function testTheImageStatesTheFindingAndTheSameFiguresStayReadableAsText(): void
    {
        $card = $this->card();
        $svg = $card->filter('svg[data-chart-svg]');

        self::assertSame('img', $svg->attr('role'));
        $label = ChartReader::plain((string) $svg->attr('aria-label'));
        self::assertStringContainsString('Il manque 30 jours de staffing sur 8 semaines', $label);
        $rows = $card->filter('table[data-chart-data] tbody tr');
        self::assertCount(8, $rows);
        foreach (ExpectedStaffing::weeks() as $i => $week) {
            $expected = ExpectedStaffing::week('P001', $week);
            $cells = $rows->eq($i)->filter('td')->each(static fn(Crawler $td): string => ChartReader::plain($td->text()));
            self::assertSame(
                [ExpectedStaffing::days($expected['ferme']), ExpectedStaffing::days($expected['provisoire']), ExpectedStaffing::days($expected['besoin']), ExpectedStaffing::days($expected['non_couvert'])],
                $cells,
                "Tableau, semaine du $week",
            );
        }
    }

    /** TASK-113: the chart shows the figures of the staffing screen, not its own. */
    public function testTheChartFiguresAreTheOnesOfTheStaffingScreen(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $screen = $this->client->request('GET', '/staffing/P001');
        $sheet = $this->client->request('GET', '/projets/P001');

        foreach (ExpectedStaffing::weeks() as $i => $week) {
            $cells = $sheet->filter('[data-chart="staffing"] table[data-chart-data] tbody tr')->eq($i)->filter('td')->each(static fn(Crawler $td): string => ChartReader::plain($td->text()));
            foreach (['ferme' => 0, 'provisoire' => 1, 'besoin' => 2] as $row => $column) {
                $cell = $screen->filter(sprintf('section[data-project="P001"] tfoot tr[data-row="%s"] td[data-week="%s"]', $row, $week));
                self::assertSame(trim($cell->text()), $cells[$column], "$row, semaine du $week");
            }
        }
    }

    /** NFR-007: an absence never appears on the project's chart, with or without its reason. */
    public function testNoAbsenceAppearsOnTheChart(): void
    {
        $text = mb_strtolower(ChartReader::plain($this->card()->text()));

        foreach (['congé', 'maladie', 'absence', 'absent', 'rtt', 'formation'] as $word) {
            self::assertStringNotContainsString($word, $text);
        }
    }

    /** The rights of the staffing screen apply as they do there: another manager's project is not found, and no chart leaks. */
    public function testAnotherManagersProjectShowsNoChartAndNotItsFigures(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $this->client->request('GET', '/projets/P001');

        self::assertResponseStatusCodeSame(404);
    }

    /** Scénario : un projet sans besoin ni affectation — la carte dit ce qui la fera apparaître. */
    public function testWithoutNeedNorAssignmentThereIsNoChartButASentence(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM affectations WHERE projet_id = 'P001'");
        $this->connection()->executeStatement("DELETE FROM besoins WHERE projet_id = 'P001'");

        $card = $this->client->request('GET', '/projets/P001')->filter('[data-chart="staffing"]');

        self::assertCount(1, $card);
        self::assertCount(0, $card->filter('svg'));
        self::assertStringContainsString('Aucun besoin ni affectation', ChartReader::plain($card->text()));
    }

    private function card(): Crawler
    {
        $this->loginAs(self::MANAGER_C01);
        $card = $this->client->request('GET', '/projets/P001')->filter('[data-chart="staffing"]');
        self::assertCount(1, $card, 'La fiche porte la carte du graphique de staffing.');

        return $card;
    }

    private function chart(): Crawler
    {
        $svg = $this->card()->filter('svg[data-chart-svg]');
        self::assertCount(1, $svg, 'La carte porte un seul graphique.');

        return $svg;
    }

    /** Days a bar stands for, read from its height on the chart's own scale. */
    private function bar(Crawler $svg, Crawler $group, string $series): float
    {
        $rect = $group->filter(sprintf('rect[data-series="%s"]', $series));
        if (0 === $rect->count()) {
            return 0.0;
        }

        return round(ChartReader::heightValue($svg, (float) $rect->attr('y'), (float) $rect->attr('height')), 1);
    }

    private function need(Crawler $svg, Crawler $group): float
    {
        return round(ChartReader::valueAt($svg, (float) $group->filter('line[data-series="besoin"]')->attr('y1')), 1);
    }
}
