<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-012 / PRJ-05: the billing schedule of a project, its states, what is left to invoice, what is
 * invoiced in advance and the alert of a late instalment. Every expected value is read from the
 * `echeancier` key of data/resultats_attendus.json, written by hand, never from the application.
 * Each test runs in a transaction that is rolled back: the fictional dataset stays intact.
 */
final class BillingScheduleTest extends AccesWebTestCase
{
    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the expected delays are those of 2027-01-18.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        $this->connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection()->rollBack();
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    public function testScenarioEtatsDeLEcheancier(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P004');

        self::assertResponseIsSuccessful();
        $screen = $crawler->filter('tr[data-echeance]')->each(static fn(Crawler $row): array => [
            'libelle' => trim($row->filter('[data-label]')->text()),
            'date' => trim($row->filter('[data-date]')->text()),
            'montant' => trim($row->filter('[data-amount]')->text()),
            'etat' => trim($row->filter('[data-state]')->text()),
        ]);
        $expected = array_map(static fn(array $row): array => [...$row, 'etat' => ExpectedBilling::stateWord($row['etat'])], ExpectedBilling::schedule('P004'));
        self::assertSame($expected, $screen, 'each instalment is to invoice, invoiced or collected, in the order of its date');
        // "Le reste à facturer sur le produit est affiché".
        self::assertSame(ExpectedBilling::remaining('P004')['affiche'], trim($crawler->filter('[data-remaining]')->text()));

        $this->client->request('GET', '/api/projets/P004/echeances');
        $api = $this->json();
        self::assertSame(array_column(ExpectedBilling::schedule('P004'), 'etat'), array_column((array) $api['echeances'], 'etat'));
        self::assertSame(ExpectedBilling::remaining('P004')['valeur'], $this->figure($api, 'reste_a_facturer'));
    }

    public function testScenarioFactureDAvance(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P001');

        self::assertResponseIsSuccessful();
        self::assertSame(ExpectedBilling::advance('P001')['affiche'], trim($crawler->filter('[data-advance]')->text()));
        self::assertCount(0, $crawler->filter('[data-remaining]'), 'an advance is named, not written as a negative remainder');
        self::assertStringNotContainsString("\u{2212}", $crawler->filter('[data-schedule="P001"]')->text(), 'no negative figure on a project invoiced in advance');

        $this->client->request('GET', '/api/projets/P001/echeances');
        $api = $this->json();
        self::assertSame(ExpectedBilling::advance('P001')['valeur'], $this->figure($api, 'facture_d_avance'));
        self::assertSame(0.0, $this->figure($api, 'reste_a_facturer'));
    }

    public function testScenarioRetardModere(): void
    {
        $case = ExpectedBilling::lateCase(7);
        $this->moveInstalment($case['date_prevue']);
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P004');

        self::assertSame($case['attendu'], $crawler->filter('[data-alert]')->attr('data-status'));
        self::assertSame($case['texte'], trim($crawler->filter('[data-alert]')->text()));
        $this->client->request('GET', '/api/projets/P004');
        $criterion = $this->criterion($this->statusPayload(), 'echeance_non_facturee');
        self::assertSame($case['attendu'], $criterion['statut'], 'the project is orange on the criterion of the instalment');
        self::assertSame((float) $case['jours'], $criterion['valeur']);
        self::assertSame((float) $case['seuil'], $criterion['seuil']);
    }

    public function testScenarioRetardCritique(): void
    {
        $case = ExpectedBilling::lateCase(20);
        $this->moveInstalment($case['date_prevue']);
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P004');

        self::assertSame($case['attendu'], $crawler->filter('[data-alert]')->attr('data-status'));
        // The alert carries its rule, its value and its threshold, in French and without a technical identifier.
        self::assertSame($case['texte'], trim($crawler->filter('[data-alert]')->text()));
        $this->client->request('GET', '/api/projets/P004/echeances');
        $alert = $this->json()['alerte'];
        self::assertIsArray($alert);
        self::assertSame($case['texte'], $alert['texte']);
        self::assertSame((float) $case['jours'], $alert['valeur']);
        self::assertSame((float) $case['seuil'], $alert['seuil']);
        self::assertSame($case['attendu'], $alert['statut']);
        $this->client->request('GET', '/api/projets/P004');
        self::assertSame($case['attendu'], $this->statusPayload()['statut'], 'the project itself turns red');
        self::assertSame('echeance_non_facturee', $this->statusPayload()['critere_declencheur']);
    }

    /** @return iterable<string, array{int, string}> the borders of the criterion, from `statut.criteres.echeance_non_facturee` */
    public static function borders(): iterable
    {
        foreach (ExpectedBilling::criterionBorders() as $case) {
            yield $case['jours'] . ' days' => [$case['jours'], $case['attendu']];
        }
    }

    #[DataProvider('borders')]
    public function testTheBordersOfTheCriterionAreTheSameOnTheScheduleAndInTheStatus(int $days, string $expected): void
    {
        $date = (new \DateTimeImmutable('2027-01-18'))->modify("-$days days")->format('Y-m-d');
        $this->moveInstalment($date);
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P004');

        'vert' === $expected
            ? self::assertCount(0, $crawler->filter('[data-alert]'), "$days days late is not an alert")
            : self::assertSame($expected, $crawler->filter('[data-alert]')->attr('data-status'), "$days days late");
        $this->client->request('GET', '/api/projets/P004');
        self::assertSame($expected, $this->criterion($this->statusPayload(), 'echeance_non_facturee')['statut']);
    }

    public function testScenarioAucuneEcheance(): void
    {
        $none = ExpectedBilling::noSchedule();
        $this->connection()->executeStatement('DELETE FROM echeances WHERE projet_id = ?', [$none['projet']]);
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/echeancier/' . $none['projet']);

        self::assertResponseIsSuccessful();
        self::assertSame($none['message'], trim($crawler->filter('[data-empty]')->text()));
        self::assertCount(0, $crawler->filter('table'), 'an explicit empty state, not a table with no row (docs/04)');
        $this->client->request('GET', '/api/projets/' . $none['projet'] . '/echeances');
        self::assertSame([], $this->json()['echeances']);
        self::assertNull($this->json()['alerte']);
    }

    /** Moves the due date of the late-invoice case, so that the delay at the reference date is the one wanted. */
    private function moveInstalment(string $date): void
    {
        $instalment = ExpectedBilling::lateInstalment();
        $moved = $this->connection()->executeStatement('UPDATE echeances SET date_prevue = ? WHERE projet_id = ? AND libelle = ?', [$date, $instalment['projet'], $instalment['libelle']]);
        self::assertSame(1, $moved, 'the instalment of the case exists in the dataset');
    }

    /** @param array<mixed> $payload */
    private function figure(array $payload, string $key): float
    {
        $figure = $payload[$key] ?? null;
        self::assertIsArray($figure);
        self::assertTrue($figure['calculable']);
        self::assertIsFloat($figure['valeur']);

        return $figure['valeur'];
    }

    /**
     * @param array<string, mixed> $status
     *
     * @return array<string, mixed>
     */
    private function criterion(array $status, string $key): array
    {
        foreach ([...(array) $status['motifs'], ...(array) $status['relances'], ...(array) $status['non_evaluables']] as $reason) {
            if (\is_array($reason) && ($reason['critere'] ?? null) === $key) {
                return array_filter($reason, \is_string(...), ARRAY_FILTER_USE_KEY);
            }
        }

        return ['statut' => 'vert', 'valeur' => null, 'seuil' => null];
    }
}
