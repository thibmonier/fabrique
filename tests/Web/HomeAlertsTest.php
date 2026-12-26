<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Acces\AccesWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * US-023 / FR-015 to FR-017, ACC-03, ACC-04: the alerts of the project manager's home, ranked by
 * gravity then by age, each carrying its rule, its value, its threshold and the link that resolves
 * it. Values and thresholds are those of data/resultats_attendus.json (written by hand), never read
 * from the application. Tests that change the dataset put it back in tearDown.
 */
final class HomeAlertsTest extends AccesWebTestCase
{
    use HomePayload;

    private const API = self::HOME_API;
    private const THRESHOLD_SENTENCE = '/^Seuil( critique)? : /u';

    private string|false $previousReferenceDate;

    /** @var list<string> statements that put the dataset back after a test changed it */
    private array $undo = [];

    protected function setUp(): void
    {
        // phpunit.xml.dist moves the reference date to 2031 on purpose; the expected figures are those of 2027-01-18.
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    protected function tearDown(): void
    {
        // Not a transaction: the client's container holds another connection than the test's, which could never see an uncommitted write.
        foreach ($this->undo as $statement) {
            $this->connection()->executeStatement($statement);
        }
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    public function testScenarioClassementParGraviteBeatsAgeWhenTheyContradict(): void
    {
        // The red project is the NEWEST one: ordering by age alone would put it last.
        $this->since('P001', 'rouge', '2027-01-17');
        $this->since('P002', 'orange', '2027-01-14');
        $this->since('P004', 'orange', '2027-01-10');
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', self::API);

        self::assertResponseIsSuccessful();
        self::assertSame(['P001', 'P004', 'P002'], $this->projectIds(), 'red first, then the two oranges from the oldest, whatever their identifiers');
    }

    public function testAlertsOfEqualGravityAndAgeKeepAStableOrderByIdentifier(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', self::API);

        self::assertSame(['P001', 'P002', 'P004'], $this->projectIds());
    }

    public function testScenarioLectureEveryAlertCarriesItsRuleItsValueItsThresholdAndItsLink(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', self::API);
        $alerts = $this->homeAlerts();

        self::assertCount(3, $alerts);
        $byProject = array_column($alerts, null, 'projet_id');
        $nbsp = "\u{00A0}";
        $thin = "\u{202F}";
        self::assertSame('Dérive', $byProject['P001']['regle']);
        self::assertSame(12.5, $byProject['P001']['valeur']);
        self::assertSame(self::threshold('derive', 'rouge'), $byProject['P001']['seuil'], 'the threshold is read from the configuration, not copied');
        self::assertSame('Atterrissage à 360 jours pour 320 vendus, soit +12,5 %.', $byProject['P001']['constat']);
        self::assertSame('Seuil critique : 10 %', $this->thresholdWithoutAge(self::text($byProject['P001']['seuil_texte'])));
        self::assertSame('Échéance non facturée', $byProject['P004']['regle']);
        self::assertSame(8.0, $byProject['P004']['valeur']);
        self::assertSame(self::threshold('echeance_non_facturee', 'orange'), $byProject['P004']['seuil']);
        self::assertSame("Échéance de 14{$thin}400{$nbsp}€ à facturer depuis 8 jours.", $byProject['P004']['constat']);
        self::assertSame('Seuil : 5 jours de retard', $this->thresholdWithoutAge(self::text($byProject['P004']['seuil_texte'])));
        self::assertSame('Atterrissage à 190 jours pour 180 vendus, soit +5,6 %.', $byProject['P002']['constat']);
        self::assertSame(self::threshold('derive', 'orange'), $byProject['P002']['seuil']);
        foreach ($alerts as $alert) {
            self::assertContains($alert['libelle'], ['Critique', 'À surveiller'], 'the gravity is a word, never a colour alone');
            self::assertMatchesRegularExpression(self::THRESHOLD_SENTENCE, self::text($alert['seuil_texte']));
        }
    }

    public function testScenarioAccesDirectDriftLeadsToTheRemainingWorkEntryOfThatProject(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', self::API);
        $byProject = array_column($this->homeAlerts(), null, 'projet_id');

        self::assertSame(['libelle' => 'Revoir le reste à faire', 'chemin' => '/projets/P001#reste-saisie'], $byProject['P001']['action']);
        self::assertSame(['libelle' => 'Voir l’échéancier', 'chemin' => '/echeancier/P004'], $byProject['P004']['action']);

        $crawler = $this->client->request('GET', '/projets/P001');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('#reste-saisie'), 'the link lands on the remaining-work entry of the project');
    }

    public function testScreenShowsTheSameAlertsInTheSameOrderWithTheSameWords(): void
    {
        $this->since('P001', 'rouge', '2027-01-17');
        $this->since('P002', 'orange', '2027-01-14');
        $this->since('P004', 'orange', '2027-01-10');
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        self::assertResponseIsSuccessful();
        self::assertSame('3 alertes sur vos 4 projets', trim($crawler->filter('h1')->text()));
        $items = $crawler->filter('[data-region="alertes"] li[data-alert]');
        self::assertSame(['P001', 'P004', 'P002'], $items->each(static fn(Crawler $li): string => (string) $li->attr('data-project')));
        $first = $items->first();
        self::assertSame('Critique', trim($first->filter('[data-severity]')->text()));
        self::assertSame('Portail adhérents', trim($first->filter('[data-project-name]')->text()));
        self::assertSame('Dérive', trim($first->filter('[data-rule]')->text()));
        self::assertSame('Atterrissage à 360 jours pour 320 vendus, soit +12,5 %.', trim($first->filter('[data-finding]')->text()));
        self::assertStringStartsWith('Seuil critique : 10 %', trim($first->filter('[data-threshold]')->text()));
        self::assertSame('/projets/P001#reste-saisie', $first->filter('a[data-action]')->attr('href'));
        self::assertSame('Revoir le reste à faire : Portail adhérents', preg_replace('/\s+/u', ' ', trim($first->filter('a[data-action]')->text())), 'the link names its project for who reads links out of context');
    }

    public function testScenarioAlerteSansRegleLisibleIsSaidAndNeverDropped(): void
    {
        $this->undo[] = 'UPDATE projets SET jours_vendus = 420 WHERE id = \'P003\'';
        $this->connection()->executeStatement('UPDATE projets SET jours_vendus = NULL WHERE id = ?', ['P003']);
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', self::API);
        $byProject = array_column($this->homeAlerts(), null, 'projet_id');

        self::assertArrayHasKey('P003', $byProject, 'an orange project whose rule cannot be named stays in the list');
        self::assertSame('Règle non lisible', $byProject['P003']['regle']);
        self::assertNull($byProject['P003']['critere']);
        self::assertNull($byProject['P003']['valeur']);
        self::assertStringContainsString('Corriger les jours vendus du projet.', self::text($byProject['P003']['constat']));
        self::assertSame('/projets/P003', self::actionPath($byProject['P003']));
    }

    public function testNoAlertSaysSoAndNamesTheDate(): void
    {
        $this->undo[] = 'UPDATE projets SET jours_vendus = 320 WHERE id = \'P001\'';
        $this->undo[] = 'UPDATE projets SET jours_vendus = 180 WHERE id = \'P002\'';
        $this->undo[] = 'UPDATE projets SET jours_vendus = 120 WHERE id = \'P004\'';
        $this->undo[] = "UPDATE echeances SET etat = 'à facturer' WHERE projet_id = 'P004' AND libelle = 'Revue trimestrielle'";
        $this->connection()->executeStatement('UPDATE projets SET jours_vendus = 1000 WHERE id IN (?, ?, ?)', ['P001', 'P002', 'P004']);
        $this->connection()->executeStatement("UPDATE echeances SET etat = 'facturé' WHERE projet_id = ? AND libelle = 'Revue trimestrielle'", ['P004']);
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/accueil');

        self::assertResponseIsSuccessful();
        self::assertSame('Aucune alerte sur vos 4 projets', trim($crawler->filter('h1')->text()));
        self::assertCount(0, $crawler->filter('li[data-alert]'));
        self::assertStringContainsString('18/01/2027', trim($crawler->filter('[data-alerts-empty]')->text()));
    }

    public function testAtMostFiveAlertsAreShownThenTheRestIsCountedWithALinkToTheList(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', self::API);
        $members = $this->homeAlerts();
        $totals = $this->homeAlertTotals();

        self::assertCount(5, $members, 'ACC-03: five at most on screen');
        // Reds by drift (P001, P005, P008) then oranges: P002 and P010 drift alike (5,6 %) and P004 less, yet identifiers decide a tie of age.
        self::assertSame(['P001', 'P005', 'P008', 'P002', 'P004'], array_column($members, 'projet_id'));
        self::assertSame(6, $totals['total'], 'three red and three orange projects in the dataset');
        self::assertSame(1, $totals['masquees']);
        self::assertSame('/projets', $totals['liste']);
    }

    /** @return list<string> */
    private function projectIds(): array
    {
        return array_map(static fn(array $a): string => self::text($a['projet_id']), $this->homeAlerts());
    }

    /** "Seuil critique : 10 % · dépassé cette semaine" -> "Seuil critique : 10 %". */
    private function thresholdWithoutAge(string $sentence): string
    {
        return explode(' · ', $sentence)[0];
    }

    /** Records that a project has had this status since that day, so the age of its alert is known. */
    private function since(string $projectId, string $status, string $day): void
    {
        $this->connection()->executeStatement(
            "INSERT INTO historique_statuts (projet_id, calcule_le, ancien_statut, nouveau_statut, critere_declencheur, motifs) VALUES (?, ?, NULL, ?, NULL, '[]')",
            [$projectId, $day, $status],
        );
    }
}
