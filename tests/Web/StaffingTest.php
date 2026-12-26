<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-013 / PRJ-08, FR-006, NFR-007: the staffing of a project over eight weeks, firm and provisional
 * told apart, the uncovered need visible, absences without a reason. What is expected comes from the
 * `staffing.huit_semaines` key of data/resultats_attendus.json, written by hand.
 *
 * The eight weeks start at REFERENCE_DATE (2027-01-18 here), never at the clock of the day.
 */
final class StaffingTest extends AccesWebTestCase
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

    /** Scénario : Huit semaines de staffing. */
    public function testEightWeeksAreShownFromTheEighteenthOfJanuary2027(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        self::assertResponseIsSuccessful();
        self::assertSame(ExpectedStaffing::weeks(), $crawler->filter('section[data-project="P001"] thead th[data-week]')->extract(['data-week']));
        self::assertSame('2027-01-18', ExpectedStaffing::weeks()[0]);
        self::assertSame('2027-03-08', ExpectedStaffing::weeks()[7]);
    }

    /** Scénario : Huit semaines de staffing (ferme et provisoire distingués, besoin non couvert visible). */
    public function testFirmAndProvisionalDaysAreTotalledApartAndTheUncoveredNeedIsShown(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        foreach (ExpectedStaffing::weeks() as $week) {
            $expected = ExpectedStaffing::week('P001', $week);
            self::assertSame(ExpectedStaffing::days($expected['ferme']), $this->footer($crawler, 'P001', 'ferme', $week), "firm days, $week");
            self::assertSame(ExpectedStaffing::days($expected['provisoire']), $this->footer($crawler, 'P001', 'provisoire', $week), "provisional days, $week");
            self::assertSame(ExpectedStaffing::days($expected['besoin']), $this->footer($crawler, 'P001', 'besoin', $week), "need, $week");
            self::assertSame('Manque ' . ExpectedStaffing::days($expected['non_couvert']) . ' j', $this->footer($crawler, 'P001', 'non-couvert', $week), "uncovered need, $week");
            self::assertCount(1, $this->footerCell($crawler, 'P001', 'non-couvert', $week)->filter('[data-uncovered]'), "uncovered need is flagged, $week");
        }
    }

    /**
     * S12 — docs/02 now says an uncovered need is critical from the first day, which is the colour
     * the mockups validated on 2026-12-24 give it (#B3261E on "−4 j"); they keep the warning colour
     * for a surplus, which announces bench time. The code used the warning colour for a shortfall,
     * so a week missing people read like a week with too many.
     */
    public function testAnUncoveredNeedCarriesTheCriticalColourAndNotTheWarningOne(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        $flagged = $crawler->filter('[data-uncovered]');
        self::assertGreaterThan(0, $flagged->count(), 'the fixture must carry at least one uncovered week');
        self::assertSame(
            $flagged->count(),
            $flagged->filter('.num-critical')->count(),
            'docs/02: an uncovered need is critical from the first day.',
        );
        self::assertCount(0, $flagged->filter('.num-warning'), 'the warning colour belongs to a surplus.');
    }

    /** Scénario : Huit semaines de staffing -- the difference between firm and provisional is not the colour alone. */
    public function testAProvisionalAssignmentIsToldFromAFirmOneByItsWordsAndNotByItsColourAlone(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        // C11 works 5.5 days firm on 2027-01-25; C17 has 2 days provisional on 2027-02-01.
        $firm = $crawler->filter('tr[data-person="C11"] td[data-week="2027-01-25"] [data-status="ferme"]');
        $provisional = $crawler->filter('tr[data-person="C17"] td[data-week="2027-02-01"] [data-status="provisoire"]');
        self::assertSame('Ferme 5,5 j', trim($firm->text()));
        self::assertSame('Provisoire 2 j', trim($provisional->text()));
        self::assertStringContainsString('staff-firm', (string) $firm->attr('class'));
        self::assertStringContainsString('staff-provisional', (string) $provisional->attr('class'));
        // A legend explains both, in words.
        self::assertStringContainsString('Provisoire', $crawler->filter('[data-legend]')->text());
        self::assertStringContainsString('Ferme', $crawler->filter('[data-legend]')->text());
    }

    /** Scénario : Besoin entièrement couvert. */
    public function testAWeekWhoseNeedIsCoveredSignalsNoUncoveredNeed(): void
    {
        // P001, week of 2027-01-18: 20 back-developer days needed, 16 assigned. Four more cover it.
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("INSERT INTO affectations (collaborateur_id, projet_id, semaine_du, jours, statut) VALUES ('C16', 'P001', '2027-01-18', 4, 'ferme')");
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        self::assertSame('Couvert', $this->footer($crawler, 'P001', 'non-couvert', '2027-01-18'));
        self::assertCount(0, $this->footerCell($crawler, 'P001', 'non-couvert', '2027-01-18')->filter('[data-uncovered]'));
        // The other weeks are untouched: the gap is not lost on the way.
        self::assertSame('Manque 4 j', $this->footer($crawler, 'P001', 'non-couvert', '2027-01-25'));
    }

    /** Scénario : Besoin entièrement couvert -- a week nobody needs anyone in has no gap either. */
    public function testAWeekWithoutAnyNeedShowsNoUncoveredNeed(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $crawler = $this->client->request('GET', '/staffing/P005');

        self::assertSame('—', $this->footer($crawler, 'P005', 'non-couvert', '2027-01-18'));
        self::assertSame('Manque 1 j', $this->footer($crawler, 'P005', 'non-couvert', '2027-01-25'));
    }

    /** Scénario : Chef de projet limité à ses équipes. */
    public function testAManagerSeesOnlyTheTeamsOfHisProjectsAndTheTotalsCoverOnlyThem(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing');

        self::assertSame(['P001', 'P002', 'P003', 'P004'], $crawler->filter('section[data-project]')->extract(['data-project']));
        $text = $crawler->filter('main')->text();
        foreach (ExpectedStaffing::outsideScope('chef_C01') as $name) {
            self::assertStringNotContainsString($name, $text, "$name is on no team of this manager");
        }
        foreach (ExpectedStaffing::weeks() as $week) {
            $total = ExpectedStaffing::total('chef_C01', $week);
            self::assertSame($this->uncoveredWords($total['non_couvert']), $this->totalCell($crawler, 'non-couvert', $week), "uncovered total, $week");
            self::assertSame(ExpectedStaffing::days($total['absences']), $this->totalCell($crawler, 'absences', $week), "absence total, $week");
        }
    }

    /** Scénario : Chef de projet limité à ses équipes -- the other manager, and a project of someone else. */
    public function testTheOtherManagerSeesHisOwnTeamsAndAProjectOfSomeoneElseIsNotFound(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $crawler = $this->client->request('GET', '/staffing');

        self::assertSame(['P005', 'P006', 'P007'], $crawler->filter('section[data-project]')->extract(['data-project']));
        foreach (ExpectedStaffing::outsideScope('chef_C02') as $name) {
            self::assertStringNotContainsString($name, $crawler->filter('main')->text(), $name);
        }
        $this->client->request('GET', '/staffing/P001');
        self::assertResponseStatusCodeSame(404);
    }

    /** Scénario : Chef de projet limité à ses équipes -- the director sees the whole entity. */
    public function testTheDirectorSeesTheTwelveProjectsAndTheTotalsOfTheWholeEntity(): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/staffing');

        self::assertCount(12, $crawler->filter('section[data-project]'));
        foreach (ExpectedStaffing::weeks() as $week) {
            $total = ExpectedStaffing::total('directeur', $week);
            self::assertSame($this->uncoveredWords($total['non_couvert']), $this->totalCell($crawler, 'non-couvert', $week), "uncovered total, $week");
            self::assertSame(ExpectedStaffing::days($total['absences']), $this->totalCell($crawler, 'absences', $week), "absence total, $week");
        }
    }

    /** Scénario : Aucun motif d'absence. */
    public function testAbsenceDaysAppearAndNoReasonIsShown(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        // C11 is absent five days on 2027-02-15; C13 on 2027-01-25, though assigned that week to nothing in P001.
        self::assertSame('Absence 5 j', trim($crawler->filter('tr[data-person="C11"] td[data-week="2027-02-15"] [data-absence]')->text()));
        self::assertSame('Absence 5 j', trim($crawler->filter('tr[data-person="C13"] td[data-week="2027-01-25"] [data-absence]')->text()));
        self::assertDoesNotMatchRegularExpression('/motif|raison|cause|maladie|cong[ée]|arrêt/iu', $crawler->filter('main')->text());
        // The table holds no reason to show: exactly these three columns, and none may be added.
        $columns = $this->connection()->fetchFirstColumn("SELECT column_name FROM information_schema.columns WHERE table_name = 'absences' ORDER BY column_name");
        self::assertSame(['collaborateur_id', 'jours', 'semaine_du'], $columns);
    }

    /** Scénario : Aucune affectation. */
    /**
     * dashboard-staffing.html, validated on 24/12/2026, heads its columns "S4 S5 S6 S7 S8 S9":
     * no padding zero. The code wrote "S03" (gap S8).
     */
    public function testAWeekIsHeadedWithoutAPaddingZero(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P001');

        $heads = $crawler->filter('thead th.num')->each(static fn($th) => trim(explode("\n", $th->text())[0]));
        self::assertNotEmpty($heads);
        foreach ($heads as $head) {
            self::assertMatchesRegularExpression('/^S[1-9]/', $head, sprintf('En-tête « %s » : le zéro de remplissage est proscrit.', $head));
        }
    }

    public function testAProjectWithoutAnyAssignmentGetsAnExplicitEmptyState(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement("DELETE FROM affectations WHERE projet_id = 'P004'");
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/staffing/P004');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Aucune affectation', $crawler->filter('section[data-project="P004"] [data-empty]')->text());
        self::assertCount(0, $crawler->filter('tr[data-person]'));

        // docs/04, precision of 26/12/2026 (gap S11): no "Personne" header above nothing, and no
        // empty Ferme / Provisoire rows; the declared need is data, so it stays.
        $table = $crawler->filter('section[data-project="P004"] table.staffing');
        self::assertStringNotContainsString('Personne', $table->filter('thead')->text());
        self::assertCount(0, $table->filter('tr[data-row="ferme"]'));
        self::assertCount(0, $table->filter('tr[data-row="provisoire"]'));
        self::assertCount(1, $table->filter('tr[data-row="besoin"]'));
        self::assertCount(1, $table->filter('tr[data-row="non-couvert"]'));
    }

    public function testAnonymousVisitorIsSentToTheLogin(): void
    {
        $this->client->request('GET', '/staffing');

        self::assertResponseRedirects('/connexion');
    }

    private function footerCell(Crawler $page, string $project, string $row, string $week): Crawler
    {
        return $page->filter(sprintf('section[data-project="%s"] tfoot tr[data-row="%s"] td[data-week="%s"]', $project, $row, $week));
    }

    private function footer(Crawler $page, string $project, string $row, string $week): string
    {
        return trim($this->footerCell($page, $project, $row, $week)->text());
    }

    private function totalCell(Crawler $page, string $row, string $week): string
    {
        return trim($page->filter(sprintf('[data-total] tr[data-row="%s"] td[data-week="%s"]', $row, $week))->text());
    }

    private function uncoveredWords(float $days): string
    {
        return 0.0 === $days ? 'Couvert' : 'Manque ' . ExpectedStaffing::days($days) . ' j';
    }
}
