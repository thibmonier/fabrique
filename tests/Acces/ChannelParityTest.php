<?php

declare(strict_types=1);

namespace App\Tests\Acces;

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

    private function screenStatus(): int
    {
        $response = $this->client->getResponse();
        if (302 === $response->getStatusCode()) {
            self::assertStringEndsWith('/connexion', (string) $response->headers->get('Location'));

            return 401;
        }

        return $response->getStatusCode();
    }
}
