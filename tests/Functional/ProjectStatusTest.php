<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Acces\AccesWebTestCase;
use App\Tests\Pilotage\ReferenceResults;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-007 / FR-020: the calculated status on the project sheet and in the API, the same one for
 * both, explained by its reasons and recorded when it changes. The expected status of every
 * project is read from data/resultats_attendus.json.
 */
final class ProjectStatusTest extends AccesWebTestCase
{
    private const WORDS = ['vert' => 'Sous contrôle', 'orange' => 'À surveiller', 'rouge' => 'Critique'];

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the expected statuses are those of 2027-01-18.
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

    /** @return iterable<string, array{string, string}> */
    public static function projects(): iterable
    {
        foreach (ReferenceResults::health() as $id => $health) {
            yield $id => [$id, $health];
        }
    }

    #[DataProvider('projects')]
    public function testFr020TheSheetNamesTheStatusOfTheReferenceInWords(string $id, string $expected): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/projets/' . $id);

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $crawler->filter('h1 [data-status]')->attr('data-status'));
        self::assertSame(self::WORDS[$expected], trim($crawler->filter('h1 [data-status]')->text()), 'a word, not only a colour');
    }

    #[DataProvider('projects')]
    public function testFr020TheApiGivesTheSameStatusAsTheSheet(string $id, string $expected): void
    {
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/projets/' . $id);
        $screenCriteria = $this->client->getCrawler()->filter('[data-reasons] [data-criterion]')->each(static fn($n): string => (string) $n->attr('data-criterion'));

        $this->client->request('GET', '/api/projets/' . $id);
        $status = $this->statusPayload();

        self::assertSame($expected, $status['statut']);
        self::assertSame(self::WORDS[$expected], $status['libelle']);
        self::assertSame($screenCriteria, self::reasonField($status, 'motifs', 'critere'), 'the reasons of the screen and of the API are the same');
    }

    public function testFr020ARedProjectExplainsWhichCriterionTriggeredItAndWhy(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');
        $this->client->request('GET', '/api/projets/P001');
        $status = $this->statusPayload();

        self::assertStringContainsString('Statut : critique depuis le 18/01/2027', $crawler->filter('[data-status-reasons] h2')->text());
        self::assertStringContainsString('Dérive : +12,5 % pour un seuil critique de 10 %', $crawler->filter('[data-reasons] [data-criterion="derive"]')->text());
        self::assertSame('derive', $status['critere_declencheur']);
        self::assertSame('2027-01-18', $status['depuis']);
        self::assertSame(12.5, self::reasonField($status, 'motifs', 'valeur')[0], 'the most severe reason comes first');
        self::assertSame(10.0, self::reasonField($status, 'motifs', 'seuil')[0]);
    }

    public function testFr020ALateInvoiceMakesTheProjectOrangeAndSaysHowLate(): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/projets/P004');

        self::assertStringContainsString('Échéance non facturée : 8 jours pour un seuil à surveiller de 5 jours', $crawler->filter('[data-reasons] [data-criterion="echeance_non_facturee"]')->text());
    }

    public function testFr020AMissingWeeklyReportIsAReminderAndLeavesAGreenProjectGreen(): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/projets/P006');

        self::assertSame('vert', $crawler->filter('h1 [data-status]')->attr('data-status'));
        self::assertCount(1, $crawler->filter('[data-reminders] [data-criterion="point_hebdomadaire_manquant"]'));
        self::assertStringContainsString('Elles ne changent pas la santé du projet', $crawler->filter('[data-status-reasons]')->text());
    }

    public function testUs007ReadingTheSheetManyTimesRecordsTheStatusOnce(): void
    {
        $this->loginAs(self::DIRECTOR);

        foreach (range(1, 5) as $unused) {
            $this->client->request('GET', '/projets/P001');
        }
        $this->client->request('GET', '/api/projets/P001');

        self::assertSame(1, $this->rowCount("SELECT COUNT(*) FROM historique_statuts WHERE projet_id = 'P001'"));
        $row = $this->connection()->fetchAssociative("SELECT * FROM historique_statuts WHERE projet_id = 'P001'");
        self::assertIsArray($row);
        self::assertSame(['rouge', 'derive'], [$row['nouveau_statut'], $row['critere_declencheur']]);
        self::assertNull($row['ancien_statut']);
    }

    public function testUs007AChangeOfDataAddsALineAndKeepsTheEarlierOne(): void
    {
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/projets/P003');
        // P003 is green; a remaining-work entry that pushes the landing past 10 % turns it red.
        $this->connection()->insert('reste_a_faire', ['projet_id' => 'P003', 'lot' => 'Lot de test', 'date_saisie' => '2027-01-18', 'jours' => '400', 'auteur_id' => 'C01']);
        try {
            $this->client->request('GET', '/projets/P003');
        } finally {
            $this->connection()->delete('reste_a_faire', ['projet_id' => 'P003', 'lot' => 'Lot de test']);
        }

        $rows = $this->connection()->fetchFirstColumn("SELECT nouveau_statut FROM historique_statuts WHERE projet_id = 'P003' ORDER BY id");
        self::assertSame(['vert', 'rouge'], $rows);
    }
}
