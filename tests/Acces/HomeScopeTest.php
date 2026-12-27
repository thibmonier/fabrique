<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Tests\Pilotage\DatasetFacts;
use App\Tests\Web\HomePayload;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-023 / TASK-123, ACC-01, NFR-004: a project manager sees neither the alerts, nor the actions,
 * nor the totals of another manager's projects, on the screen and in the API alike. C01 owns P001
 * to P004, C02 owns P005 to P007 (data/projets.csv). Each test names what it protects, and the
 * mutation that proved it (removing the door, then putting it back) is in the report of the sprint.
 */
final class HomeScopeTest extends AccesWebTestCase
{
    use HomePayload;

    private const API = self::HOME_API;

    /** Names of projects of other managers, as C01 must never read them. */
    private const NOT_C01 = ['API logistique', 'Espace client', 'Moteur de réservation', 'Refonte e-commerce', 'Socle mobile', 'Back-office'];

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    protected function tearDown(): void
    {
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    public function testNfr004TheAlertsOfAManagerAreHisOwnProjectsOnly(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', self::API);

        self::assertSame(['P001', 'P002', 'P004'], array_column($this->homeAlerts(), 'projet_id'));
        self::assertSame(3, $this->homeAlertTotals()['total'], 'the count and the title follow the scope too');
        self::assertSame(4, $this->homeBody()['nombre_projets']);
    }

    public function testNfr004TheActionsOfAManagerAreHisOwnProjectsOnly(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $this->client->request('GET', self::API);

        self::assertSame(['P006', 'P007'], array_column($this->homeTodo(), 'projet_id'), 'P011, without a report too, is C04\'s');
    }

    public function testNfr004TheFiguresAreTheTotalsOfHisProjectsAndOfNoOtherManagers(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $crawler = $this->client->request('GET', '/accueil');

        $oracle = self::oracleProjects();
        $landing = array_sum(array_map(static fn(string $id): float => self::number($oracle[$id]['atterrissage'] ?? null), ['P005', 'P006', 'P007']));
        $sold = array_sum(array_map(fn(string $id): float => $this->soldDays($id), ['P005', 'P006', 'P007']));
        $expectedDrift = number_format(($landing / $sold - 1) * 100, 1, ',', '');
        self::assertSame(($landing > $sold ? '+' : '') . $expectedDrift . ' %', $this->figure($crawler, 'derive'), 'drift of the sums of C02\'s three projects');
    }

    public function testNfr004TheTimeEnteredCountsHisProjectsOnly(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        // data/temps.csv, week of 11/01/2027: P001 13 + P002 6 + P003 13 + P004 6.
        self::assertSame('38 j', $this->figure($crawler, 'temps'));
    }

    public function testNfr004NoNameOfAnotherManagersProjectReachesTheScreenOrTheApi(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $screen = (string) $this->client->request('GET', '/accueil')->html();
        $this->client->request('GET', self::API);
        $api = (string) $this->client->getResponse()->getContent();

        foreach (self::NOT_C01 as $name) {
            self::assertStringNotContainsString($name, $screen, "the screen shows « $name »");
            self::assertStringNotContainsString($name, $api, "the API shows « $name »");
        }
    }

    public function testScreenAndApiCarryTheSameScope(): void
    {
        foreach ([self::MANAGER_C01, self::MANAGER_C02] as $email) {
            $this->logoutClient();
            $this->loginAs($email);
            $crawler = $this->client->request('GET', '/accueil');
            $this->client->request('GET', self::API);

            $screenAlerts = $crawler->filter('li[data-alert]')->each(static fn(Crawler $li): string => (string) $li->attr('data-project'));
            $screenTodo = $crawler->filter('li[data-todo]')->each(static fn(Crawler $li): string => (string) $li->attr('data-project'));
            self::assertSame(array_column($this->homeAlerts(), 'projet_id'), $screenAlerts, "alerts of $email");
            self::assertSame(array_column($this->homeTodo(), 'projet_id'), $screenTodo, "actions of $email");
            self::assertSame($this->homeBody()['titre'], trim($crawler->filter('h1')->text()), "title of $email");
        }
    }

    public function testTheDirectorSeesEveryProjectThroughTheSamePolicy(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', self::API);

        self::assertSame(12, $this->homeBody()['nombre_projets']);
    }

    /** @return iterable<string, array{string}> */
    public static function homeChannels(): iterable
    {
        yield 'screen' => ['/accueil'];
        yield 'API' => [self::API];
    }

    #[DataProvider('homeChannels')]
    public function testNfr004ANobodyGetsNothing(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertNotSame(200, $this->client->getResponse()->getStatusCode(), 'an anonymous visitor must not read the home page');
        self::assertStringNotContainsString('Portail adhérents', (string) $this->client->getResponse()->getContent());
    }

    private function figure(Crawler $page, string $key): string
    {
        return trim($page->filter(sprintf('[data-figure="%s"] [data-figure-value]', $key))->text());
    }

    private function soldDays(string $id): float
    {
        foreach (file(DatasetFacts::dataPath() . '/projets.csv', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $cells = str_getcsv($line, ';', '"', '');
            if ($id === $cells[0]) {
                return (float) $cells[5];
            }
        }
        throw new \LogicException("Projet $id absent de data/projets.csv");
    }
}
