<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Tests\Web\ExpectedProjectList;
use PHPUnit\Framework\Attributes\DataProvider;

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
}
