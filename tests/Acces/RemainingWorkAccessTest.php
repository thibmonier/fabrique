<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Role;
use App\Acces\Http\AccessRefusedException;
use App\Tests\Pilotage\ReferenceResults;
use App\Acces\Entity\Utilisateur;
use App\Web\Portfolio\RemainingWorkService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * US-011 / TASK-085, NFR-005: who may enter remaining work, who may adjust it, and who may do
 * neither. A project manager enters on their own projects; the director adjusts on every project;
 * a project that is not yours answers exactly what a project that does not exist answers. The
 * answers are checked on the API and on the screen, and the write is checked on the table: a
 * refusal that came after the write would not protect anything.
 */
final class RemainingWorkAccessTest extends AccesWebTestCase
{
    use InteractsWithLiveComponents;
    use RestoresRemainingWork;

    private const ANONYMOUS = null;

    private string|false $previousReferenceDate;

    protected function setUp(): void
    {
        $this->previousReferenceDate = getenv('REFERENCE_DATE');
        putenv('REFERENCE_DATE=2027-01-18');
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2027-01-18';
        parent::setUp();
        $this->connection()->executeStatement('TRUNCATE historique_statuts RESTART IDENTITY');
        $this->snapshotRemainingWork();
    }

    protected function tearDown(): void
    {
        $this->restoreRemainingWork();
        false === $this->previousReferenceDate ? putenv('REFERENCE_DATE') : putenv('REFERENCE_DATE=' . $this->previousReferenceDate);
        $_SERVER['REFERENCE_DATE'] = $_ENV['REFERENCE_DATE'] = '2031-03-05';
        parent::tearDown();
    }

    public function testTheTableOfRightsGivesEntryToTheManagerAndAdjustmentToTheDirectorOnly(): void
    {
        $policy = new AccessPolicy();

        self::assertSame(Action::RemainingWorkEnter, $policy->remainingWorkWriteAction(Role::ChefDeProjet));
        self::assertSame(Action::RemainingWorkAdjust, $policy->remainingWorkWriteAction(Role::Directeur));
    }

    /**
     * Project P001 belongs to C01, P005 to C02. Author: what the table must say of who wrote it.
     *
     * @return iterable<string, array{?string, string, int, ?string}> actor, project, status, author id written (null: nothing written)
     */
    public static function writers(): iterable
    {
        yield 'anonymous / P001' => [self::ANONYMOUS, 'P001', 401, null];
        yield 'C01 on their own P001' => [self::MANAGER_C01, 'P001', 200, 'C01'];
        yield 'C01 on the P005 of C02' => [self::MANAGER_C01, 'P005', 404, null];
        yield 'C01 on a project that does not exist' => [self::MANAGER_C01, 'P999', 404, null];
        yield 'C02 on the P001 of C01' => [self::MANAGER_C02, 'P001', 404, null];
        yield 'C02 on their own P005' => [self::MANAGER_C02, 'P005', 200, 'C02'];
        yield 'director on P001' => [self::DIRECTOR, 'P001', 200, 'U09'];
        yield 'director on P005' => [self::DIRECTOR, 'P005', 200, 'U09'];
        yield 'director on a project that does not exist' => [self::DIRECTOR, 'P999', 404, null];
    }

    #[DataProvider('writers')]
    public function testTheApiWritesOnlyWhereTheActorMayAndSaysSoBeforeWriting(?string $email, string $project, int $status, ?string $author): void
    {
        if (null !== $email) {
            $this->loginAs($email);
        }
        $before = $this->snapshot();

        $this->client->request('PUT', "/api/projets/$project/lots/Global/reste-a-faire", [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['jours' => 11.5, 'valeur_precedente' => $this->todayDays($project, 'Global')], JSON_THROW_ON_ERROR));

        self::assertSame($status, $this->client->getResponse()->getStatusCode());
        $after = $this->snapshot();
        if (null === $author) {
            self::assertSame($before, $after, 'a refused entry writes nothing');

            return;
        }
        self::assertSame($author, $this->row($project, 'Global')['auteur_id'], 'the author is the actor, not what the caller says');
        self::assertSame('11.50', $this->row($project, 'Global')['jours']);
    }

    /** The same people, the same projects, on the screen's own door: the project sheet component. */
    #[DataProvider('writers')]
    public function testTheScreenGivesTheSameAnswerAsTheApi(?string $email, string $project, int $status, ?string $author): void
    {
        if (null === $email) {
            $this->client->catchExceptions(true);
            $this->client->request('POST', '/_components/ProjectSheetLive/save', ['data' => '{}']);
            self::assertTrue($this->client->getResponse()->isRedirect(), 'the form leads an anonymous visitor to the login');

            return;
        }
        $this->loginAs($email);
        $before = $this->snapshot();
        $screenStatus = 200;
        try {
            $component = $this->createLiveComponent('ProjectSheetLive', ['projectId' => $project, 'lot' => 'Global', 'expected' => $this->todayDays($project, 'Global')], $this->client);
            $component->set('days', '11,5')->call('save');
        } catch (AccessRefusedException $refused) {
            $screenStatus = $refused->decision->httpStatus();
        }

        self::assertSame($status, $screenStatus);
        null === $author ? self::assertSame($before, $this->snapshot(), 'a refused entry writes nothing') : self::assertSame($author, $this->row($project, 'Global')['auteur_id']);
    }

    public function testAnAdjustmentByTheDirectorIsTracedAsComingFromThemAndNotFromTheProjectManager(): void
    {
        $expected = ReferenceResults::remainingWork('ajustement_du_directeur');
        $this->loginAs(self::DIRECTOR);

        $project = $expected->string('projet');
        $lot = $expected->string('lot');
        $this->client->request('PUT', "/api/projets/$project/lots/$lot/reste-a-faire", [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['jours' => $expected->float('jours'), 'valeur_precedente' => $expected->float('valeur_precedente'), 'auteur_id' => 'C02'], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($expected->string('auteur_id'), $this->row($project, $lot)['auteur_id'], 'an author sent in the body is ignored');
    }

    /**
     * The screen reads the sheet first, which refuses by itself: this goes to the history and to the
     * value of the day through their own door, so that the door is proved and not only hidden behind another.
     */
    public function testTheHistoryAndTheValueOfTheDayAreRefusedOnTheirOwnDoorToAnotherManager(): void
    {
        $container = self::getContainer();
        $user = $container->get(EntityManagerInterface::class)->find(Utilisateur::class, 'U02');
        self::assertInstanceOf(Utilisateur::class, $user);
        $container->get(TokenStorageInterface::class)->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $service = $container->get(RemainingWorkService::class);

        foreach (['history' => static fn() => $service->history('P001'), 'today' => static fn() => $service->daysToday('P001', 'Recette')] as $name => $read) {
            try {
                $read();
                self::fail("$name of a project that is not theirs was read");
            } catch (AccessRefusedException $refused) {
                self::assertSame(404, $refused->decision->httpStatus(), $name);
            }
        }
        self::assertNotEmpty($service->history('P005'), 'their own project is readable');
    }

    public function testAProjectManagerCannotReadTheHistoryOfAProjectThatIsNotTheirs(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/projets/P005');

        self::assertResponseStatusCodeSame(404);
        self::assertStringNotContainsString('data-remaining-work', (string) $this->client->getResponse()->getContent());
    }

    private function todayDays(string $project, string $lot): ?string
    {
        $days = $this->connection()->fetchOne('SELECT jours FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$project, $lot, ReferenceResults::date()]);

        return false === $days ? null : self::text($days);
    }

    /** @return array<string, mixed> */
    private function row(string $project, string $lot): array
    {
        $row = $this->connection()->fetchAssociative('SELECT jours, auteur_id FROM reste_a_faire WHERE projet_id = ? AND lot = ? AND date_saisie = ?', [$project, $lot, ReferenceResults::date()]);
        self::assertIsArray($row, "$project / $lot holds nothing for today");

        return $row;
    }

    /** @return list<array<string, mixed>> */
    private function snapshot(): array
    {
        return $this->connection()->fetchAllAssociative('SELECT * FROM reste_a_faire ORDER BY projet_id, lot, date_saisie');
    }
}
