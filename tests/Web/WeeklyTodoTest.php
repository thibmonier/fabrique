<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-023 / TASK-120, TASK-121: "À faire cette semaine". docs/03 names the projects without a weekly
 * report in week 2 (P006, P007, P011); P006 and P007 belong to C02, and C01 owes none. The missing
 * time and the overdue actions of the mockup are illustrative there and are not listed.
 */
final class WeeklyTodoTest extends AccesWebTestCase
{
    use HomePayload;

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

    public function testEachProjectWithoutAWeeklyReportIsAnItemOfItsOwnManagerOnly(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $this->client->request('GET', self::HOME_API);
        $items = $this->homeTodo();

        self::assertSame(['P006', 'P007'], array_column($items, 'projet_id'), 'docs/03: P006 and P007 are C02\'s, P011 is C04\'s');
        self::assertSame('Remplir le point hebdomadaire', $items[0]['titre']);
        self::assertSame('/projets/P006', self::actionPath($items[0]));
    }

    public function testAnItemWithNoDateInventsNoUrgency(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $this->client->request('GET', self::HOME_API);
        $items = $this->homeTodo();
        self::assertNull($items[0]['echeance']);

        $crawler = $this->client->request('GET', '/accueil');
        self::assertStringNotContainsString('avant le', $crawler->filter('[data-region="a-faire"]')->text());
    }

    public function testThePrimaryButtonIsTheFirstLineAndTheOthersAreSecondary(): void
    {
        $this->loginAs(self::MANAGER_C02);

        $crawler = $this->client->request('GET', '/accueil');

        $classes = $crawler->filter('[data-todo] button[data-action]')->each(static fn(Crawler $b): string => (string) $b->attr('class'));
        self::assertSame(['btn btn-primary', 'btn btn-secondary'], $classes);
        self::assertSame('Commencer : Espace client', preg_replace('/\s+/u', ' ', trim($crawler->filter('[data-todo] button')->first()->text())));
        self::assertSame('/projets/P006', $crawler->filter('[data-todo] form')->first()->attr('action'));
    }

    public function testAManagerWithNothingToDoIsToldSo(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        self::assertCount(0, $crawler->filter('[data-todo]'));
        self::assertStringContainsString('Rien à faire cette semaine', trim($crawler->filter('[data-todo-empty]')->text()));
    }
}
