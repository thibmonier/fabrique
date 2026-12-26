<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-009 / PRJ-01, FR-001: the list of projects, its default sort by drift, its scope per profile,
 * its empty state and its "not computable" drift. What is expected comes from the `liste_projets`
 * key of data/resultats_attendus.json, written by hand, never from the application.
 */
final class ProjectListTest extends AccesWebTestCase
{
    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the expected health is that of 2027-01-18.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    public function testSortedByDriftByDefault(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets');

        self::assertResponseIsSuccessful();
        // "Mes quatre projets et aucun autre", "triés par dérive décroissante".
        self::assertSame(ExpectedProjectList::order('chef_C01', 'derive'), $crawler->filter('tbody tr[data-project]')->extract(['data-project']));
        foreach (ExpectedProjectList::displayedProjects() as $id) {
            $shown = ExpectedProjectList::display($id);
            $row = $crawler->filter(sprintf('tr[data-project="%s"]', $id));
            self::assertSame($shown['derive'], self::cell($row, 'data-drift'), "drift of $id");
            self::assertSame($shown['marge_vendue'], self::cell($row, 'data-margin'), "margin of $id");
            self::assertStringContainsString($shown['sante'], (string) $row->filter('[data-status]')->attr('data-status'), "health of $id");
            self::assertStringContainsString($shown['jalon'], self::cell($row, 'data-milestone'), "milestone of $id");
        }
    }

    public function testTheDirectorSeesAllTwelveProjects(): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/projets');

        self::assertSame(ExpectedProjectList::order('directeur', 'derive'), $crawler->filter('tbody tr[data-project]')->extract(['data-project']));
    }

    public function testTheSortByNextMilestoneFollowsTheDateAndLivesInTheUrl(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets?tri=jalon');

        self::assertSame(ExpectedProjectList::order('chef_C01', 'jalon'), $crawler->filter('tbody tr[data-project]')->extract(['data-project']));
        // The sort is kept while navigating: the URL carries it, so the browser's Back button returns to it.
        $this->client->click($crawler->filter('tbody a')->first()->link());
        self::assertRouteSame('app_project');
        $back = $this->client->back();
        self::assertSame(ExpectedProjectList::order('chef_C01', 'jalon'), $back->filter('tbody tr[data-project]')->extract(['data-project']));
    }

    public function testTheSortHeadersAreLinksAndTellWhichOneIsActive(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets');

        self::assertSame('descending', $crawler->filter('th[data-sort="derive"]')->attr('aria-sort'));
        self::assertCount(1, $crawler->filter('th[aria-sort]'));
        self::assertStringContainsString('tri=jalon', (string) $crawler->filter('th[data-sort="jalon"] a')->attr('href'));
    }

    public function testAnUnknownSortIsRefusedInsteadOfIgnored(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/projets?tri=hasard');

        self::assertResponseStatusCodeSame(400);
    }

    public function testAManagerWithoutProjectGetsAnExplicitEmptyState(): void
    {
        $this->client->getContainer()->get(UserProvisioner::class)->create('U10', 'sans.projet@example.invalid', 'Sans Projet', Role::ChefDeProjet, 'C99', $this->password);
        $this->loginAs('sans.projet@example.invalid');

        $crawler = $this->client->request('GET', '/projets');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-empty]', 'Aucun projet');
        self::assertCount(0, $crawler->filter('table'));
    }

    public function testASoldDaysOfZeroGivesANotComputableDriftAndAnOrangeProject(): void
    {
        $zero = ExpectedProjectList::soldDaysAtZero();
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement('UPDATE projets SET jours_vendus = 0 WHERE id = ?', [$zero['projet']]);
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets');

        $row = $crawler->filter(sprintf('tr[data-project="%s"]', $zero['projet']));
        self::assertSame($zero['derive'], self::cell($row, 'data-drift'));
        self::assertSame($zero['sante'], $row->filter('[data-status]')->attr('data-status'));
        // Not a zero: the project is not sorted among the drifts it has none of, it goes last.
        $ids = $crawler->filter('tbody tr[data-project]')->extract(['data-project']);
        self::assertSame($zero['projet'], end($ids));
    }

    protected function tearDown(): void
    {
        if ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    private static function cell(Crawler $row, string $attribute): string
    {
        return trim($row->filter(sprintf('[%s]', $attribute))->text());
    }
}
