<?php

declare(strict_types=1);

namespace App\Acces\Security;

use App\Acces\Domain\AccessEvent;
use App\Acces\Journal\AccessJournal;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Expires an authenticated session after a period of inactivity (NFR-004, rule 11: 15 to 30 min).
 * It runs before the firewall, so an expired session reaches it as anonymous and is answered like
 * any other unauthenticated request. The clock is injected, never `time()`.
 */
final readonly class IdleSessionListener
{
    public const LAST_ACTIVITY = 'acces.last_activity';
    public const EXPIRED_FLASH = 'session_expiree';
    private const SECURITY_TOKEN_KEY = '_security_main';

    public function __construct(
        private ClockInterface $clock,
        private AccessJournal $journal,
        private int $idleSeconds,
    ) {}

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 9)]
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasPreviousSession()) {
            return;
        }
        $session = $request->getSession();
        if (!$session->has(self::SECURITY_TOKEN_KEY)) {
            return;
        }
        $now = $this->clock->now()->getTimestamp();
        $last = $session->get(self::LAST_ACTIVITY);
        // Fail closed: an authenticated session without a timestamp counts as expired.
        if (!is_int($last) || $now - $last > $this->idleSeconds) {
            $session->invalidate();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add(self::EXPIRED_FLASH, 'Votre session a expiré après une période d\'inactivité.');
            }
            $this->journal->record(AccessEvent::SessionExpired);

            return;
        }
        $session->set(self::LAST_ACTIVITY, $now);
    }
}
