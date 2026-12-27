<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Tests\Pilotage\ExpectedValues;
use App\Tests\Pilotage\ReferenceResults;
use App\Tests\Web\ExpectedProjectList;
use App\Tests\Web\ExpectedStaffing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * US-008 / FR-028, API-02, NFR-004: the rights matrix on BOTH accesses. For each operation that
 * exists as a screen and as an API call, each actor gets the same answer from both, and that
 * answer is the one docs/01 prescribes. Project P001 belongs to C01, P005 to C02.
 *
 * Statuses: an unauthenticated screen redirects to the login form (302), which is the screen's
 * form of the API's 401.
 */
final class ChannelParityTest extends AccesWebTestCase
{
    use InteractsWithLiveComponents;
    use RestoresRemainingWork;

    private const ANONYMOUS = null;

    /** @return iterable<string, array{string, ?string, string, string, int}> */
    public static function operations(): iterable
    {
        $operations = [
            // [name, screen url, api url, [anonymous, C01, C02, director]]
            ['list of projects', '/accueil', '/api/projets', [401, 200, 200, 200]],
            ['own project P001', '/projets/P001', '/api/projets/P001', [401, 200, 404, 200]],
            ['project P005 of another manager', '/projets/P005', '/api/projets/P005', [401, 404, 200, 200]],
            ['project that does not exist', '/projets/P999', '/api/projets/P999', [401, 404, 404, 404]],
            ['daily cost by profile', '/couts-profils', '/api/couts-profils', [401, 403, 403, 200]],
            // US-034 / TASK-054: the anomaly report of an import. Reading it is the director's right (ImportData).
            ['report of an import that does not exist', '/imports/IMP-9999', '/api/imports/IMP-9999', [401, 403, 403, 404]],
            // US-004 / TASK-051, TASK-052: the anomaly report is read from the same import, by the same right.
            ['anomaly report of an import that does not exist', '/imports/IMP-9999', '/api/anomalies?import=IMP-9999', [401, 403, 403, 404]],
        ];
        $actors = ['anonymous' => self::ANONYMOUS, 'C01' => self::MANAGER_C01, 'C02' => self::MANAGER_C02, 'director' => self::DIRECTOR];
        foreach ($operations as [$name, $screen, $api, $expected]) {
            $i = 0;
            foreach ($actors as $label => $email) {
                yield sprintf('%s / %s', $name, $label) => [$name, $email, $screen, $api, $expected[$i++]];
            }
        }
    }

    #[DataProvider('operations')]
    public function testScreenAndApiGiveTheSameAnswerAndItIsTheOnePrescribed(string $name, ?string $email, string $screen, string $api, int $expected): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request('GET', $api);
        $apiStatus = $this->client->getResponse()->getStatusCode();
        $this->client->request('GET', $screen);
        $screenStatus = $this->screenStatus();

        self::assertSame($expected, $apiStatus, "API, $name");
        self::assertSame($expected, $screenStatus, "Screen, $name");
    }

    /** @return iterable<string, array{?string, string}> */
    public static function statusReaders(): iterable
    {
        $actors = ['anonymous' => self::ANONYMOUS, 'C01' => self::MANAGER_C01, 'C02' => self::MANAGER_C02, 'director' => self::DIRECTOR];
        foreach ($actors as $label => $email) {
            foreach (['P001', 'P004', 'P005', 'P006', 'P009', 'P999'] as $id) {
                yield sprintf('%s / %s', $label, $id) => [$email, $id];
            }
        }
    }

    /**
     * US-034 / TASK-054, FR-027: the status of a project, for every actor and not only the director.
     * Where an actor may read it, both channels say the same thing; where they may not, both refuse alike.
     */
    #[DataProvider('statusReaders')]
    public function testStatusIsTheSameOnBothChannelsForEveryActor(?string $email, string $id): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }
        $this->client->request('GET', '/api/projets/' . $id);
        $apiStatus = $this->client->getResponse()->getStatusCode();
        $status = 200 === $apiStatus ? $this->statusPayload() : [];
        $crawler = $this->client->request('GET', '/projets/' . $id);
        $screenStatus = $this->screenStatus();

        self::assertSame($apiStatus, $screenStatus, "Status of $id: both channels answer alike");
        if (200 === $apiStatus) {
            self::assertSame($crawler->filter('h1 [data-status]')->attr('data-status'), $status['statut']);
            self::assertSame(
                $crawler->filter('[data-reasons] [data-criterion]')->each(static fn($n): string => (string) $n->attr('data-criterion')),
                self::reasonField($status, 'motifs', 'critere'),
            );
        }
    }

    /**
     * The operations the sprint adds, as the API names them in docs (api.md). One that has no route
     * yet is a gap and is reported as skipped, naming the task that closes it, so that it neither
     * hides nor blocks the stories delivered in parallel; the day the route exists the test runs.
     *
     * @return iterable<string, array{string, string, string}>
     */
    public static function sprintTwoOperations(): iterable
    {
        yield 'project and its calculated status' => ['/api/projets/{id}', 'US-007', ''];
        yield 'report of an import' => ['/api/imports/{id}', 'US-004', ''];
        yield 'list of anomalies' => ['/api/anomalies', 'US-004', 'TASK-051'];
        yield 'detail of a calculation' => ['/api/projets/{id}/calculs/{indicateur}', 'US-006', 'TASK-068'];
    }

    #[DataProvider('sprintTwoOperations')]
    public function testEverySprintTwoOperationHasItsApiRoute(string $path, string $story, string $closingTask): void
    {
        $paths = array_map(static fn($route): string => $route->getPath(), self::getContainer()->get('router')->getRouteCollection()->all());

        if ('' !== $closingTask && !in_array($path, $paths, true)) {
            self::markTestSkipped(sprintf('Gap: %s is not exposed yet (%s, closed by %s).', $path, $story, $closingTask));
        }
        self::assertContains($path, $paths, sprintf('%s has no API operation (%s).', $path, $story));
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function searches(): iterable
    {
        yield 'C01 by name' => [self::MANAGER_C01, 'intranet', ['P002']];
        yield 'C01 by client' => [self::MANAGER_C01, 'armor', ['P001']];
        yield 'C01 cannot reach a project of C02' => [self::MANAGER_C01, 'logistique', []];
        yield 'director reaches it' => [self::DIRECTOR, 'logistique', ['P005']];
    }

    /**
     * US-034 / TASK-058: the only filter a screen offers is the search `q` of the top bar. The API
     * offers it too, with the same rights and the same totals: it narrows the visible list, never widens it.
     *
     * @param list<string> $expectedIds
     */
    #[DataProvider('searches')]
    public function testTheSearchOfTheScreenNarrowsTheApiListTheSameWay(string $email, string $query, array $expectedIds): void
    {
        $this->loginAs($email);
        $this->client->request('GET', '/api/projets?q=' . $query);
        $body = $this->json();
        $members = $body['membres'];
        self::assertIsArray($members);
        $apiIds = array_map(static fn(mixed $p): mixed => is_array($p) ? $p['id'] : null, $members);
        $crawler = $this->client->request('GET', '/accueil?q=' . $query);
        $screenIds = $crawler->filter('tbody a[href^="/projets/"]')->each(static fn($a): string => substr((string) $a->attr('href'), strlen('/projets/')));

        self::assertSame($screenIds, $apiIds);
        self::assertSame($expectedIds, $apiIds);
        self::assertSame(count($expectedIds), $body['total']);
    }

    /** US-007 criterion: the status and its criterion figure in GET /api/projets, and are the ones of the sheet. */
    public function testEveryProjectOfTheApiListCarriesItsCalculatedStatus(): void
    {
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/api/projets');
        $members = $this->json()['membres'];
        self::assertIsArray($members);

        foreach ($members as $member) {
            self::assertIsArray($member);
            $fromList = $this->statusOf($member);
            $this->client->request('GET', '/api/projets/' . self::text($member['id']));
            self::assertSame($this->statusPayload()['statut'], $fromList['statut'], self::text($member['id']));
        }
    }

    public function testApiRefusalOfAnotherManagersProjectIs404AndNotForbidden(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets/P005');

        self::assertResponseStatusCodeSame(404);
        self::assertSame('/erreurs/introuvable', $this->json()['type']);
    }

    public function testHiddenProjectAndMissingProjectAreIndistinguishableByTheApi(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets/P005');
        $hidden = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/api/projets/P999');
        $missing = (string) $this->client->getResponse()->getContent();

        self::assertSame($hidden, $missing);
        self::assertStringNotContainsString('P005', $hidden);
    }

    /** @return iterable<string, array{string}> */
    public static function projectsOfEveryStatus(): iterable
    {
        foreach (['P001', 'P004', 'P006', 'P009'] as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('projectsOfEveryStatus')]
    public function testUs007ScreenAndApiCarryTheSameStatusAndTheSameReasons(string $id): void
    {
        $this->loginAs(self::DIRECTOR);

        $crawler = $this->client->request('GET', '/projets/' . $id);
        $screen = [
            'status' => $crawler->filter('h1 [data-status]')->attr('data-status'),
            'reasons' => $crawler->filter('[data-reasons] [data-criterion]')->each(static fn($n): string => (string) $n->attr('data-criterion')),
            'reminders' => $crawler->filter('[data-reminders] [data-criterion]')->each(static fn($n): string => (string) $n->attr('data-criterion')),
        ];
        $this->client->request('GET', '/api/projets/' . $id);
        $status = $this->statusPayload();

        self::assertSame($screen['status'], $status['statut']);
        self::assertSame($screen['reasons'], self::reasonField($status, 'motifs', 'critere'));
        self::assertSame($screen['reminders'], self::reasonField($status, 'relances', 'critere'));
    }

    public function testBothChannelsListExactlyTheSameProjects(): void
    {
        foreach ([self::MANAGER_C01 => 4, self::MANAGER_C02 => 3, self::DIRECTOR => 12] as $email => $count) {
            $this->logoutClient();
            $this->loginAs($email);
            $this->client->request('GET', '/api/projets');
            $members = $this->json()['membres'];
            self::assertIsArray($members);
            $apiIds = array_map(static fn(mixed $p): mixed => is_array($p) ? $p['id'] : null, $members);
            $crawler = $this->client->request('GET', '/accueil');
            $screenIds = $crawler->filter('tbody a[href^="/projets/"]')->each(static fn($a): string => substr((string) $a->attr('href'), strlen('/projets/')));

            self::assertCount($count, $apiIds, $email);
            // The same projects: the order is no longer shared with /accueil, since the API sorts by drift
            // by default (US-009). The order is asserted against /projets in the list test below.
            sort($apiIds);
            sort($screenIds);
            self::assertSame($apiIds, $screenIds, $email);
        }
    }

    public function testManagerTotalsCoverOnlyTheirOwnProjectsOnBothChannels(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets');
        $body = $this->json();
        $crawler = $this->client->request('GET', '/accueil');

        // P001 + P002 + P003 + P004 = 320 + 180 + 420 + 120 days; 12 projects would be 2 620.
        self::assertSame(4, $body['total']);
        self::assertIsArray($body['totaux']);
        self::assertEquals(1040.0, $body['totaux']['jours_vendus']);
        self::assertStringContainsString('1 040', $crawler->filter('tfoot')->text());
    }

    public function testDirectorSeesTheTwelveProjectsAndTheDailyCost(): void
    {
        $this->loginAs(self::DIRECTOR);
        $this->client->request('GET', '/api/projets');
        $listBody = $this->json();
        $this->client->request('GET', '/api/couts-profils');

        self::assertSame(12, $listBody['total']);
        self::assertResponseIsSuccessful();
        self::assertNotEmpty($this->json()['profils']);
    }

    public function testActionsForbiddenToTheProfileAreAbsentFromTheScreenNotDisabled(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $manager = $this->client->request('GET', '/accueil');
        $this->logoutClient();
        $this->loginAs(self::DIRECTOR);
        $director = $this->client->request('GET', '/accueil');

        self::assertCount(0, $manager->filter('a[href="/couts-profils"]'), 'Daily cost link must be absent for a project manager');
        self::assertStringNotContainsString('Coût journalier', $manager->text());
        self::assertCount(1, $director->filter('a[href="/couts-profils"]'));
    }

    public function testUnauthenticatedApiAnswersWithAProblemDocument(): void
    {
        $this->client->request('GET', '/api/projets');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame('/erreurs/identifiants-invalides', $this->json()['type']);
    }

    public function testARouteNotListedAsPublicRequiresASessionByDefault(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseRedirects('/connexion');

        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);

        $this->client->request('GET', '/sante');
        self::assertResponseIsSuccessful();
    }

    public function testEveryRefusalIsJournalled(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/couts-profils');
        $this->client->request('GET', '/api/projets/P005');

        $details = $this->connection()->fetchFirstColumn("SELECT detail FROM journal_acces WHERE evenement = 'acces_refuse' ORDER BY id");
        self::assertSame(['cost.daily.view: 403', 'project.view: 404'], $details);
    }

    /**
     * @param array<mixed> $member
     *
     * @return array<string, mixed>
     */
    private function statusOf(array $member): array
    {
        $indicators = $member['indicateurs'] ?? null;
        $status = \is_array($indicators) ? ($indicators['statut_calcule'] ?? null) : null;
        self::assertIsArray($status, 'a project of the list carries no calculated status');

        return array_filter($status, \is_string(...), ARRAY_FILTER_USE_KEY);
    }

    private function screenStatus(): int
    {
        $response = $this->client->getResponse();
        if (302 === $response->getStatusCode()) {
            self::assertStringEndsWith('/connexion', (string) $response->headers->get('Location'));

            return 401;
        }

        return $response->getStatusCode();
    }


    /** @return iterable<string, array{string, string}> */
    public static function listSorts(): iterable
    {
        foreach ([self::MANAGER_C01, self::MANAGER_C02, self::DIRECTOR] as $email) {
            foreach (['derive', 'jalon'] as $sort) {
                yield sprintf('%s / %s', $email, $sort) => [$email, $sort];
            }
        }
    }

    /**
     * US-009 / TASK-074: the list of projects holds the same projects, in the same order, on the
     * screen and in the API, for either sort. The expected order is the hand-written one.
     */
    #[DataProvider('listSorts')]
    public function testTheListOfProjectsIsTheSameAndInTheSameOrderOnBothChannels(string $email, string $sort): void
    {
        $this->loginAs($email);

        $this->client->request('GET', '/api/projets?tri=' . $sort . '&par_page=100');
        $api = array_map(static fn(mixed $m): mixed => \is_array($m) ? $m['id'] : null, (array) $this->json()['membres']);
        $crawler = $this->client->request('GET', '/projets?tri=' . $sort);
        $screen = $crawler->filter('tbody tr[data-project]')->extract(['data-project']);

        self::assertSame($screen, $api);
        if (self::DIRECTOR === $email) {
            self::assertSame(ExpectedProjectList::order('directeur', $sort), $api);
        } elseif (self::MANAGER_C01 === $email) {
            self::assertSame(ExpectedProjectList::order('chef_C01', $sort), $api);
        }
    }

    /** @return iterable<string, array{string, ?string, string, string, int}> US-012: the billing schedule, screen and API, for every actor */
    public static function billingSchedules(): iterable
    {
        $operations = [
            ['billing schedule of own project P004', '/echeancier/P004', '/api/projets/P004/echeances', [401, 200, 404, 200]],
            ['billing schedule of another manager\'s project P005', '/echeancier/P005', '/api/projets/P005/echeances', [401, 404, 200, 200]],
            ['billing schedule of a project that does not exist', '/echeancier/P999', '/api/projets/P999/echeances', [401, 404, 404, 404]],
        ];
        $actors = ['anonymous' => self::ANONYMOUS, 'C01' => self::MANAGER_C01, 'C02' => self::MANAGER_C02, 'director' => self::DIRECTOR];
        foreach ($operations as [$name, $screen, $api, $expected]) {
            $i = 0;
            foreach ($actors as $label => $email) {
                yield sprintf('%s / %s', $name, $label) => [$name, $email, $screen, $api, $expected[$i++]];
            }
        }
    }

    #[DataProvider('billingSchedules')]
    public function testTheBillingScheduleGivesTheSameAnswerOnBothChannelsAndItIsThePrescribedOne(string $name, ?string $email, string $screen, string $api, int $expected): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request('GET', $screen);
        $screenStatus = $this->screenStatus();
        $this->client->request('GET', $api);

        self::assertSame($expected, $screenStatus, "$name, screen");
        self::assertSame($expected, $this->client->getResponse()->getStatusCode(), "$name, API");
    }

    /** US-012 / TASK-089: the screen and the API carry the same instalments and the same figures. */
    public function testTheBillingScheduleCarriesTheSameFiguresOnBothChannels(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/echeancier/P004');
        $screen = $crawler->filter('tr[data-echeance] [data-label]')->each(static fn($n): string => trim($n->text()));
        $this->client->request('GET', '/api/projets/P004/echeances');
        $api = $this->json();

        self::assertSame($screen, array_column((array) $api['echeances'], 'libelle'));
        self::assertSame($crawler->filter('[data-alert]')->count(), null === $api['alerte'] ? 0 : 1);
    }

    /** @return iterable<string, array{string, ?string, int}> */
    public static function staffingRights(): iterable
    {
        $expected = ['P001' => [401, 200, 404, 200], 'P005' => [401, 404, 200, 200], 'P999' => [401, 404, 404, 404]];
        $actors = ['anonymous' => self::ANONYMOUS, 'C01' => self::MANAGER_C01, 'C02' => self::MANAGER_C02, 'director' => self::DIRECTOR];
        foreach ($expected as $id => $statuses) {
            $i = 0;
            foreach ($actors as $label => $email) {
                yield sprintf('%s / %s', $id, $label) => [$id, $email, $statuses[$i++]];
            }
        }
    }

    /**
     * US-013 / TASK-096, PRJ-08: the staffing of a project answers the same status on the screen and
     * in the API for every actor. Another manager's project and a missing one are the same 404.
     */
    #[DataProvider('staffingRights')]
    public function testStaffingAnswersTheSameStatusOnBothChannels(string $id, ?string $email, int $expected): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request('GET', '/api/projets/' . $id . '/staffing');
        $apiStatus = $this->client->getResponse()->getStatusCode();
        $this->client->request('GET', '/staffing/' . $id);

        self::assertSame($expected, $apiStatus, "API, staffing of $id");
        self::assertSame($expected, $this->screenStatus(), "Screen, staffing of $id");
    }

    /** @return iterable<string, array{string}> */
    public static function staffingReaders(): iterable
    {
        yield 'C01' => [self::MANAGER_C01];
        yield 'director' => [self::DIRECTOR];
    }

    /**
     * US-013 / TASK-096: the figures of the screen and of the API are the same ones, for the
     * weeks of the project and for each person, and both agree with the hand-written expectation.
     * The eight weeks start at the dataset's reference date, so the test sets it, then puts it back.
     */
    #[DataProvider('staffingReaders')]
    public function testStaffingFiguresAreTheSameOnBothChannels(string $email): void
    {
        $this->withReferenceDate('2027-01-18', function () use ($email): void {
            $this->loginAs($email);
            $this->client->request('GET', '/api/projets/P001/staffing');
            $api = $this->json();
            $crawler = $this->client->request('GET', '/staffing/P001');

            self::assertIsArray($api['semaines']);
            foreach ($api['semaines'] as $week) {
                self::assertIsArray($week);
                $day = self::text($week['semaine_du']);
                $expected = ExpectedStaffing::week('P001', $day);
                self::assertSame($expected['non_couvert'], $week['non_couvert'], "API uncovered need, $day");
                self::assertSame($expected['ferme'], $week['ferme'], "API firm days, $day");
                $cell = fn(string $row): string => trim($crawler->filter(sprintf('tfoot tr[data-row="%s"] td[data-week="%s"]', $row, $day))->text());
                self::assertSame(ExpectedStaffing::days(self::number($week['ferme'])), $cell('ferme'), "screen and API firm days, $day");
                self::assertSame(ExpectedStaffing::days(self::number($week['provisoire'])), $cell('provisoire'), "screen and API provisional days, $day");
                self::assertSame(ExpectedStaffing::days(self::number($week['besoin'])), $cell('besoin'), "screen and API need, $day");
                self::assertStringContainsString(ExpectedStaffing::days(self::number($week['non_couvert'])), $cell('non-couvert'), "screen and API uncovered need, $day");
            }
            $apiPeople = array_map(static fn(mixed $p): mixed => \is_array($p) ? $p['collaborateur_id'] : null, (array) $api['equipe']);
            self::assertSame($crawler->filter('tr[data-person]')->extract(['data-person']), $apiPeople, 'the same people, in the same order');
        });
    }

    /**
     * US-013 / TASK-094, NFR-007: no reason of absence leaves the API. An absence is a number of
     * days: every key of the answer is one the contract names, and none of them is a reason.
     */
    public function testNoReasonOfAbsenceLeavesTheApi(): void
    {
        $this->withReferenceDate('2027-01-18', function (): void {
            $this->loginAs(self::DIRECTOR);
            $this->client->request('GET', '/api/projets/P001/staffing');
            $api = $this->json();

            self::assertSame(['id', 'projet', 'semaines', 'equipe', 'vide'], array_keys($api));
            foreach ((array) $api['equipe'] as $person) {
                self::assertIsArray($person);
                self::assertSame(['collaborateur_id', 'nom', 'profil', 'semaines'], array_keys($person));
                foreach ((array) $person['semaines'] as $week) {
                    self::assertIsArray($week);
                    self::assertSame(['semaine_du', 'ferme', 'provisoire', 'absence'], array_keys($week));
                }
            }
            self::assertDoesNotMatchRegularExpression('/motif|raison|cause|maladie|cong[ée]/iu', (string) $this->client->getResponse()->getContent());
        });
    }

    /** @return iterable<string, array{string}> */
    public static function refusedRemainingWork(): iterable
    {
        foreach (ReferenceResults::remainingWork('valeurs_refusees')->keys() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * US-011 / TASK-102: the entry of remaining work on the form (a Live Component) and on
     * PUT /api/projets/{id}/lots/{lot}/reste-a-faire refuse the same values with the same French
     * sentence, and keep the previous value on both. The rights of the two doors are in RemainingWorkAccessTest.
     */
    #[DataProvider('refusedRemainingWork')]
    public function testARefusedRemainingWorkEntryReadsTheSameOnTheScreenAndTheApi(string $name): void
    {
        $refused = ReferenceResults::remainingWork('valeurs_refusees', $name);
        $this->snapshotRemainingWork();
        $this->loginAs(self::MANAGER_C01);

        try {
            $this->client->request('PUT', '/api/projets/P001/lots/Recette/reste-a-faire', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['jours' => $refused->string('saisie')], JSON_THROW_ON_ERROR));
            $api = $this->json();
            $screen = $this->createLiveComponent('ProjectSheetLive', ['projectId' => 'P001'], $this->client)->set('lot', 'Recette')->set('days', $refused->string('saisie'))->call('save')->render()->toString();

            self::assertResponseStatusCodeSame(200, 'the screen answers with the form and its message');
            self::assertSame($refused->string('message'), (new ExpectedValues($api))->children('violations')[0]->string('message'));
            self::assertStringContainsString(htmlspecialchars($refused->string('message'), ENT_QUOTES | ENT_SUBSTITUTE), $screen, 'the screen says the same sentence');
        } finally {
            $this->restoreRemainingWork();
        }
    }

    /** Runs a test body at another reference date: the container is rebuilt for it, and the suite's date is restored after. */
    private function withReferenceDate(string $date, \Closure $body): void
    {
        $previous = $_SERVER['REFERENCE_DATE'] ?? '2031-03-05';
        $this->setReferenceDate($date);
        try {
            static::ensureKernelShutdown();
            $this->client = static::createClient();
            $this->client->disableReboot();
            $body();
        } finally {
            $this->setReferenceDate(\is_string($previous) ? $previous : '2031-03-05');
        }
    }

    private function setReferenceDate(string $date): void
    {
        putenv('REFERENCE_DATE=' . $date);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = $date;
    }

    /**
     * TASK-128, US-035 / FR-014: the four cards the sheet opens with say exactly what the API says.
     * The screen formats, the API gives the number; both read the same calculation.
     */
    public function testTheFourCardsSayWhatTheApiSays(): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/api/projets/P001');
        $payload = $this->json()['indicateurs'];
        self::assertIsArray($payload);
        /** @var array<string, mixed> $indicators */
        $indicators = $payload;
        $crawler = $this->client->request('GET', '/projets/P001');

        self::assertSame(['atterrissage', 'marge_terminaison', 'facture', 'avancement'], $crawler->filter('.figures [data-figure]')->extract(['data-figure']));
        foreach (self::cardsAgainstTheApi() as $key => $expected) {
            $shown = self::plain(trim($crawler->filter(sprintf('[data-figure="%s"] [data-figure-value]', $key))->text()));
            self::assertSame($expected($indicators), $shown, "screen and API diverge on $key");
        }
    }

    /**
     * @return array<string, callable(array<string, mixed>): string>
     */
    private static function cardsAgainstTheApi(): array
    {
        return [
            'atterrissage' => static fn(array $i): string => self::decimal(self::valueOf($i['atterrissage'])) . ' j',
            'marge_terminaison' => static fn(array $i): string => self::decimal(self::valueOf($i['marge_terminaison']), 1) . ' %',
            'facture' => static fn(array $i): string => self::grouped(self::number($i['facture'])) . ' €',
            'avancement' => static fn(array $i): string => self::decimal(self::valueOf($i['avancement']), 1) . ' %',
        ];
    }

    /** @param mixed $figure the API writes a calculated figure as {valeur, unite} */
    private static function valueOf(mixed $figure): float
    {
        self::assertIsArray($figure);

        return self::number($figure['valeur']);
    }

    private static function decimal(float $value, int $places = 0): string
    {
        $written = number_format($value, $places, ',', '');

        return 1 === $places ? rtrim(rtrim($written, '0'), ',') ?: '0' : $written;
    }

    private static function grouped(float $value): string
    {
        return number_format($value, 0, ',', ' ');
    }

    /** Thousands and units are separated by narrow or non-breaking spaces on the screen. */
    private static function plain(string $text): string
    {
        return str_replace(["\u{202F}", "\u{00A0}", "\u{2009}"], ' ', $text);
    }

    private static function number(mixed $value): float
    {
        self::assertIsNumeric($value);

        return (float) $value;
    }
}
