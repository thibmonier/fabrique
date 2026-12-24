<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Journal\AccessJournal;
use App\Acces\Security\IdleSessionListener;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * US-008 / NFR-004 / ACC-xx, rule 11 (A07): the 20-minute inactivity limit, tested on the listener
 * itself with the injected clock. Every test would fail if the expiry were neutralised.
 */
final class IdleSessionListenerTest extends AccesWebTestCase
{
    private const LIMIT = 1200;
    private const TOKEN_KEY = '_security_main';

    private IdleSessionListener $listener;

    protected function setUp(): void
    {
        parent::setUp();
        $journal = new AccessJournal(self::getContainer()->get(EntityManagerInterface::class), $this->clock, 'test-secret');
        $this->listener = new IdleSessionListener($this->clock, $journal, self::LIMIT);
    }

    public function testSessionIdleForLongerThanTheLimitIsInvalidatedJournaledAndExplained(): void
    {
        $session = $this->authenticatedSession(lastActivity: $this->now() - (self::LIMIT + 1));

        $this->handle($this->requestWith($session));

        self::assertFalse($session->has(self::TOKEN_KEY), 'The security token must be gone');
        self::assertSame(['session_expiree'], $this->journalEvents());
        self::assertSame(['Votre session a expiré après une période d\'inactivité.'], $session->getFlashBag()->get(IdleSessionListener::EXPIRED_FLASH));
    }

    public function testSessionIdleForExactlyTheLimitIsStillValid(): void
    {
        $session = $this->authenticatedSession(lastActivity: $this->now() - self::LIMIT);

        $this->handle($this->requestWith($session));

        self::assertTrue($session->has(self::TOKEN_KEY));
        self::assertSame([], $this->journalEvents());
    }

    public function testActivityWithinTheLimitRenewsTheClock(): void
    {
        $session = $this->authenticatedSession(lastActivity: $this->now() - 600);

        $this->handle($this->requestWith($session));

        self::assertSame($this->now(), $session->get(IdleSessionListener::LAST_ACTIVITY));
        self::assertTrue($session->has(self::TOKEN_KEY));
        self::assertSame([], $this->journalEvents());
    }

    public function testAuthenticatedSessionWithoutTimestampFailsClosed(): void
    {
        $session = $this->authenticatedSession(lastActivity: null);

        $this->handle($this->requestWith($session));

        self::assertFalse($session->has(self::TOKEN_KEY));
        self::assertSame(['session_expiree'], $this->journalEvents());
    }

    public function testAForgedNonIntegerTimestampFailsClosed(): void
    {
        $session = $this->authenticatedSession(lastActivity: '9999999999');

        $this->handle($this->requestWith($session));

        self::assertFalse($session->has(self::TOKEN_KEY));
        self::assertSame(['session_expiree'], $this->journalEvents());
    }

    public function testExpiredSessionWithoutFlashSupportIsStillInvalidated(): void
    {
        $session = $this->createMock(SessionInterface::class);
        $session->method('has')->willReturn(true);
        $session->method('getName')->willReturn('MOCKSESSID');
        $session->method('get')->willReturn($this->now() - self::LIMIT - 1);
        $session->expects(self::once())->method('invalidate');

        $this->handle($this->requestWith($session));

        self::assertSame(['session_expiree'], $this->journalEvents());
    }

    public function testSubRequestsAreNotJudged(): void
    {
        $session = $this->authenticatedSession(lastActivity: $this->now() - 10 * self::LIMIT);

        $this->handle($this->requestWith($session), HttpKernelInterface::SUB_REQUEST);

        self::assertTrue($session->has(self::TOKEN_KEY));
        self::assertSame([], $this->journalEvents());
    }

    public function testRequestWithoutPreviousSessionIsLeftAlone(): void
    {
        $session = $this->authenticatedSession(lastActivity: $this->now() - 10 * self::LIMIT);
        $request = Request::create('/api/me');
        $request->setSession($session);

        $this->handle($request);

        self::assertTrue($session->has(self::TOKEN_KEY), 'No session cookie: nothing to expire');
        self::assertSame([], $this->journalEvents());
    }

    public function testAnonymousSessionIsNeitherTimestampedNorJournaled(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set('something', 'else');

        $this->handle($this->requestWith($session));

        self::assertFalse($session->has(IdleSessionListener::LAST_ACTIVITY));
        self::assertSame([], $this->journalEvents());
    }

    private function authenticatedSession(int|string|null $lastActivity): Session
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set(self::TOKEN_KEY, 'serialized-token');
        if (null !== $lastActivity) {
            $session->set(IdleSessionListener::LAST_ACTIVITY, $lastActivity);
        }

        return $session;
    }

    private function requestWith(SessionInterface $session): Request
    {
        $request = Request::create('/api/me');
        $request->cookies->set($session->getName(), 'fictional-session-id');
        $request->setSession($session);

        return $request;
    }

    private function handle(Request $request, int $type = HttpKernelInterface::MAIN_REQUEST): void
    {
        ($this->listener)(new RequestEvent(static::$kernel ?? self::bootKernel(), $request, $type));
    }

    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }

    /** @return list<string> */
    private function journalEvents(): array
    {
        return array_map(self::text(...), $this->connection()->fetchFirstColumn('SELECT evenement FROM journal_acces ORDER BY id'));
    }
}
