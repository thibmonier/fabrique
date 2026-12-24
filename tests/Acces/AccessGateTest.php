<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Decision;
use App\Acces\Entity\Utilisateur;
use App\Acces\Http\AccessGate;
use App\Acces\Http\AccessRefusedException;
use App\Acces\Journal\AccessJournal;
use App\Acces\Security\ActorFactory;
use App\Acces\Security\CurrentActor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

/**
 * US-008 / FR-028, NFR-005, OWASP A01 and A09: the gate refuses by default, answers 404 for a
 * hidden project, and journals every refusal with the user, the action and the status -- never
 * the data that was asked for.
 */
final class AccessGateTest extends AccesWebTestCase
{
    private AccessGate $gate;

    protected function setUp(): void
    {
        parent::setUp();
        $journal = new AccessJournal(self::getContainer()->get(EntityManagerInterface::class), $this->clock, 'test-secret');
        $current = new CurrentActor(self::getContainer()->get(Security::class), new ActorFactory());
        $this->gate = new AccessGate(new AccessPolicy(), $current, $journal);
    }

    public function testAnAllowedActionReturnsTheActorAndLeavesNoRefusalInTheJournal(): void
    {
        $this->actAs(self::MANAGER_C01);

        $actor = $this->gate->authorize(Action::NoteWrite, 'C01');

        self::assertSame('U01', $actor->userId);
        self::assertSame([], $this->journal());
    }

    public function testAForbiddenActionIsRefusedWith403AndJournaledWithTheUser(): void
    {
        $this->actAs(self::MANAGER_C01);

        $decision = $this->refusalOf(fn() => $this->gate->authorize(Action::DailyCostView));

        self::assertSame(Decision::Forbidden, $decision);
        self::assertSame([['acces_refuse', 'U01', 'cost.daily.view: 403']], $this->journal());
    }

    public function testAnotherManagersProjectIsRefusedWith404NotForbidden(): void
    {
        $this->actAs(self::MANAGER_C01);

        $decision = $this->refusalOf(fn() => $this->gate->authorize(Action::ProjectView, 'C02'));

        self::assertSame(Decision::NotFound, $decision);
        self::assertSame([['acces_refuse', 'U01', 'project.view: 404']], $this->journal());
    }

    public function testNobodyIsRefusedWith401AndJournaledWithoutUser(): void
    {
        $decision = $this->refusalOf(fn() => $this->gate->authorize(Action::ProjectView));

        self::assertSame(Decision::Unauthenticated, $decision);
        self::assertSame([['acces_refuse', null, 'project.view: 401']], $this->journal());
    }

    public function testAuthenticatedOnlyOperationsReturnTheActorOrRefuseAnonymous(): void
    {
        $decision = $this->refusalOf(fn() => $this->gate->authorizeAuthenticated());
        self::assertSame(Decision::Unauthenticated, $decision);
        self::assertSame([['acces_refuse', null, 'project.view: 401']], $this->journal());

        $this->actAs(self::DIRECTOR);
        self::assertSame('U09', $this->gate->authorizeAuthenticated()->userId);
    }

    public function testAMissingProjectAnswersLikeAHiddenOne(): void
    {
        $this->actAs(self::MANAGER_C01);
        $missing = $this->refusalOf(fn() => $this->gate->missingProject());
        $hidden = $this->refusalOf(fn() => $this->gate->authorize(Action::ProjectView, 'C02'));

        self::assertSame(Decision::NotFound, $missing);
        self::assertSame($hidden, $missing, 'A missing project must be indistinguishable from a hidden one');
    }

    public function testAMissingProjectForAnonymousIs401(): void
    {
        self::assertSame(Decision::Unauthenticated, $this->refusalOf(fn() => $this->gate->missingProject()));
    }

    private function refusalOf(callable $call): Decision
    {
        try {
            $call();
        } catch (AccessRefusedException $e) {
            return $e->decision;
        }
        self::fail('The gate should have refused');
    }

    private function actAs(string $email): void
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }

    /** @return list<array{string, ?string, ?string}> */
    private function journal(): array
    {
        $rows = $this->connection()->fetchAllAssociative('SELECT evenement, utilisateur_id, detail FROM journal_acces ORDER BY id');

        return array_map(static fn(array $r): array => [self::text($r['evenement']), self::textOrNull($r['utilisateur_id']), self::textOrNull($r['detail'])], $rows);
    }
}
