<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Entity\Utilisateur;
use App\Acces\Journal\AccessJournal;
use App\Acces\Security\IdleSessionListener;
use App\Acces\Security\SecurityAuditSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * US-008 / NFR-004, OWASP A09 (rule 11): every authentication event leaves a trace in the journal,
 * and no trace holds a password, a token or an e-mail address. The events are built by hand so
 * each branch of the subscriber is exercised and asserted.
 */
final class SecurityAuditSubscriberTest extends AccesWebTestCase
{
    private AccessJournal $journal;
    private SecurityAuditSubscriber $subscriber;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journal = new AccessJournal(self::getContainer()->get(EntityManagerInterface::class), $this->clock, 'test-secret');
        $this->subscriber = new SecurityAuditSubscriber($this->journal, $this->clock);
    }

    public function testLoginSuccessIsJournaledForTheUserAndStartsTheInactivityClock(): void
    {
        $user = $this->account(self::MANAGER_C01);
        $request = $this->requestWithSession(Request::create('/api/login', 'POST'));

        $this->subscriber->onLoginSuccess($this->successEvent($user, $request));

        self::assertSame([['connexion', 'U01', null]], $this->rows());
        self::assertSame($this->clock->now()->getTimestamp(), $request->getSession()->get(IdleSessionListener::LAST_ACTIVITY));
    }

    public function testLoginSuccessOfAForeignUserTypeIsJournaledWithoutUserId(): void
    {
        $request = $this->requestWithSession(Request::create('/api/login', 'POST'));

        $this->subscriber->onLoginSuccess($this->successEvent(new InMemoryUser('someone', null), $request));

        self::assertSame([['connexion', null, null]], $this->rows());
    }

    public function testFailedJsonLoginKeepsOnlyAKeyedHashOfTheIdentifier(): void
    {
        $request = Request::create('/api/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['email' => 'Camille.Roux@example.invalid', 'password' => 'wrong-password-0123456789'], JSON_THROW_ON_ERROR));

        $this->subscriber->onLoginFailure($this->failureEvent(new BadCredentialsException(), $request));

        $rows = $this->rows();
        self::assertSame([['echec_connexion', null, $this->journal->fingerprint(self::MANAGER_C01)]], $rows);
        self::assertStringNotContainsString('wrong-password', json_encode($this->allColumns(), JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('example.invalid', json_encode($this->allColumns(), JSON_THROW_ON_ERROR));
    }

    public function testFailedFormLoginReadsTheUsernameField(): void
    {
        $request = Request::create('/connexion', 'POST', ['_username' => self::MANAGER_C02, '_password' => 'wrong-password-0123456789']);

        $this->subscriber->onLoginFailure($this->failureEvent(new BadCredentialsException(), $request));

        self::assertSame([['echec_connexion', null, $this->journal->fingerprint(self::MANAGER_C02)]], $this->rows());
    }

    public function testThrottledAttemptIsJournaledAsSuchAndNotAsAPlainFailure(): void
    {
        $request = Request::create('/connexion', 'POST', ['_username' => self::MANAGER_C01]);

        $this->subscriber->onLoginFailure($this->failureEvent(new TooManyLoginAttemptsAuthenticationException(), $request));

        self::assertSame([['connexion_limitee', null, $this->journal->fingerprint(self::MANAGER_C01)]], $this->rows());
    }

    public function testFailureWithAnUnusableIdentifierIsStillJournaledWithoutFingerprint(): void
    {
        $jsonArray = Request::create('/api/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['email' => ['a', 'b']], JSON_THROW_ON_ERROR));
        $jsonMissing = Request::create('/api/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}');
        $formMissing = Request::create('/connexion', 'POST', ['_password' => 'x']);

        foreach ([$jsonArray, $jsonMissing, $formMissing] as $request) {
            $this->subscriber->onLoginFailure($this->failureEvent(new BadCredentialsException(), $request));
        }

        self::assertSame([['echec_connexion', null, null], ['echec_connexion', null, null], ['echec_connexion', null, null]], $this->rows());
    }

    public function testLogoutIsJournaledForTheUserWhoLeft(): void
    {
        $user = $this->account(self::DIRECTOR);

        $this->subscriber->onLogout(new LogoutEvent(Request::create('/api/logout', 'POST'), new UsernamePasswordToken($user, 'main', $user->getRoles())));

        self::assertSame([['deconnexion', 'U09', null]], $this->rows());
    }

    public function testLogoutWithoutATokenIsJournaledAnonymously(): void
    {
        $this->subscriber->onLogout(new LogoutEvent(Request::create('/api/logout', 'POST'), null));

        self::assertSame([['deconnexion', null, null]], $this->rows());
    }

    private function account(string $email): Utilisateur
    {
        $user = self::getContainer()->get('doctrine')->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(Utilisateur::class, $user);

        return $user;
    }

    private function requestWithSession(Request $request): Request
    {
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function successEvent(UserInterface $user, Request $request): LoginSuccessEvent
    {
        $passport = new SelfValidatingPassport(new UserBadge($user->getUserIdentifier(), static fn(): UserInterface => $user));

        return new LoginSuccessEvent($this->createStub(AuthenticatorInterface::class), $passport, new UsernamePasswordToken($user, 'main', $user->getRoles()), $request, null, 'main');
    }

    private function failureEvent(\Symfony\Component\Security\Core\Exception\AuthenticationException $exception, Request $request): LoginFailureEvent
    {
        return new LoginFailureEvent($exception, $this->createStub(AuthenticatorInterface::class), $request, null, 'main');
    }

    /** @return list<array{string, ?string, ?string}> */
    private function rows(): array
    {
        $rows = $this->connection()->fetchAllAssociative('SELECT evenement, utilisateur_id, identifiant_empreinte FROM journal_acces ORDER BY id');

        return array_map(static fn(array $r): array => [self::text($r['evenement']), self::textOrNull($r['utilisateur_id']), self::textOrNull($r['identifiant_empreinte'])], $rows);
    }

    /** @return list<array<string, mixed>> */
    private function allColumns(): array
    {
        return $this->connection()->fetchAllAssociative('SELECT * FROM journal_acces');
    }
}
