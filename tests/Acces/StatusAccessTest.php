<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Decision;
use App\Acces\Entity\Utilisateur;
use App\Acces\Http\AccessRefusedException;
use App\Web\Portfolio\ProjectStatusService;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * US-007 / NFR-004, ACC-10: the calculated status of a project is a steering figure. A project
 * manager sees the status of their own projects, the director sees them all, a project that is not
 * yours is a plain 404 (not a 403) on both channels, and the history is held to the same rights as
 * the current status. Project P001 belongs to C01, P005 to C02.
 *
 * The mutations that prove these tests protect something are listed in the report of the sprint.
 */
final class StatusAccessTest extends AccesWebTestCase
{
    private const WORDS = ['Critique', 'À surveiller', 'Sous contrôle'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
    }

    protected function tearDown(): void
    {
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        parent::tearDown();
    }

    public function testNfr004AManagerSeesTheStatusOfTheirOwnProjectOnBothChannels(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $crawler = $this->client->request('GET', '/projets/P001');
        self::assertResponseIsSuccessful();
        $word = trim($crawler->filter('h1 [data-status]')->text());
        $this->client->request('GET', '/api/projets/P001');
        self::assertResponseIsSuccessful();

        self::assertContains($word, self::WORDS);
        self::assertSame($word, $this->statusPayload()['libelle']);
    }

    /** @return iterable<string, array{string}> */
    public static function otherManagersProjects(): iterable
    {
        yield 'screen' => ['/projets/P005'];
        yield 'API' => ['/api/projets/P005'];
    }

    #[DataProvider('otherManagersProjects')]
    public function testNfr004TheStatusOfAnotherManagersProjectIsA404ThatLeaksNoStatus(string $url): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', $url);
        $body = (string) $this->client->getResponse()->getContent();

        self::assertResponseStatusCodeSame(404);
        foreach ([...self::WORDS, 'statut_calcule', 'depuis', 'Dérive'] as $leak) {
            self::assertStringNotContainsString($leak, $body, "a hidden project must not reveal {$leak}");
        }
    }

    #[DataProvider('otherManagersProjects')]
    public function testNfr004AHiddenProjectAndAMissingOneAnswerTheSame(string $hiddenUrl): void
    {
        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', $hiddenUrl);
        $hidden = self::withoutNonces((string) $this->client->getResponse()->getContent());
        $this->client->request('GET', str_replace('P005', 'P999', $hiddenUrl));
        $missing = self::withoutNonces((string) $this->client->getResponse()->getContent());

        self::assertSame($missing, $hidden);
    }

    public function testNfr004TheDirectorSeesTheStatusOfEveryProjectOnBothChannels(): void
    {
        $this->loginAs(self::DIRECTOR);

        foreach (range(1, 12) as $n) {
            $id = sprintf('P%03d', $n);
            $this->client->request('GET', '/api/projets/' . $id);
            self::assertResponseIsSuccessful("API, $id");
            self::assertContains($this->statusPayload()['libelle'], self::WORDS);
            $this->client->request('GET', '/projets/' . $id);
            self::assertResponseIsSuccessful("screen, $id");
        }
    }

    /** @return iterable<string, array{?string, string, int}> */
    public static function refusedReads(): iterable
    {
        yield 'manager, other manager project, screen' => [self::MANAGER_C01, '/projets/P005', 404];
        yield 'manager, other manager project, API' => [self::MANAGER_C01, '/api/projets/P005', 404];
        yield 'manager, unknown project, API' => [self::MANAGER_C01, '/api/projets/P999', 404];
        yield 'anonymous, API' => [null, '/api/projets/P001', 401];
        yield 'anonymous, screen' => [null, '/projets/P001', 302];
    }

    #[DataProvider('refusedReads')]
    public function testNfr004ARefusedReadLeavesNoTraceInTheHistory(?string $email, string $url, int $expected): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }

        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame($expected);
        self::assertSame(0, $this->rowCount('SELECT COUNT(*) FROM historique_statuts'), 'a refused request must not record a status');
    }

    public function testNfr004TheHistoryOfAProjectIsOnlyRecordedAndShownThroughTheRightToReadIt(): void
    {
        $this->loginAs(self::MANAGER_C02);
        $this->client->request('GET', '/api/projets/P005');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->rowCount("SELECT COUNT(*) FROM historique_statuts WHERE projet_id = 'P005'"));
        $this->logoutClient();

        $this->loginAs(self::MANAGER_C01);
        $this->client->request('GET', '/projets/P005');
        $screen = (string) $this->client->getResponse()->getContent();
        $this->client->request('GET', '/api/projets/P005');
        $api = (string) $this->client->getResponse()->getContent();

        self::assertResponseStatusCodeSame(404);
        self::assertStringNotContainsString('depuis le', $screen);
        self::assertStringNotContainsString('depuis', $api);
        self::assertSame(1, $this->rowCount("SELECT COUNT(*) FROM historique_statuts WHERE projet_id = 'P005'"), 'the refused reader added nothing');
    }

    public function testNfr004TheDirectorReadsTheSinceDateOfAnyProject(): void
    {
        $this->loginAs(self::DIRECTOR);

        $this->client->request('GET', '/api/projets/P005');

        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', self::text($this->statusPayload()['depuis']));
    }

    /** @return iterable<string, array{?string, string, Decision}> */
    public static function serviceReads(): iterable
    {
        yield 'another manager\'s project' => [self::MANAGER_C01, 'P005', Decision::NotFound];
        yield 'unknown project' => [self::MANAGER_C01, 'P999', Decision::NotFound];
        yield 'nobody, own project' => [null, 'P001', Decision::Unauthenticated];
    }

    /**
     * The service is the door a channel that does not exist yet (the exports) will use: it must
     * refuse by itself, with no HTTP rule in front of it, and write nothing when it refuses.
     */
    #[DataProvider('serviceReads')]
    public function testNfr004TheStatusServiceRefusesByItselfAndRecordsNothing(?string $email, string $project, Decision $expected): void
    {
        if (null !== $email) {
            $this->actAs($email);
        }

        try {
            self::getContainer()->get(ProjectStatusService::class)->forProject($project);
            self::fail('The status service should have refused.');
        } catch (AccessRefusedException $refusal) {
            self::assertSame($expected, $refusal->decision);
        }

        self::assertSame(0, $this->rowCount('SELECT COUNT(*) FROM historique_statuts'));
    }

    public function testNfr004TheStatusServiceAnswersTheOwnerOfTheProject(): void
    {
        $this->actAs(self::MANAGER_C01);

        $health = self::getContainer()->get(ProjectStatusService::class)->forProject('P001');

        self::assertSame('P001', $health->status->projectId);
    }

    private function actAs(string $email): void
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }

    private static function withoutNonces(string $html): string
    {
        return (string) preg_replace('/ nonce="[^"]*"/', '', $html);
    }
}
