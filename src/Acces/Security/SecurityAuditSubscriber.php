<?php

declare(strict_types=1);

namespace App\Acces\Security;

use App\Acces\Domain\AccessEvent;
use App\Acces\Entity\Utilisateur;
use App\Acces\Journal\AccessJournal;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/** Journals the authentication events (OWASP A09) and starts the inactivity clock at login. */
final readonly class SecurityAuditSubscriber
{
    public function __construct(private AccessJournal $journal, private ClockInterface $clock) {}

    #[AsEventListener]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        $event->getRequest()->getSession()->set(IdleSessionListener::LAST_ACTIVITY, $this->clock->now()->getTimestamp());
        $this->journal->record(AccessEvent::LoginSuccess, $user instanceof Utilisateur ? $user->getId() : null);
    }

    #[AsEventListener]
    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $identifier = $this->identifierOf($event);
        $throttled = $event->getException() instanceof TooManyLoginAttemptsAuthenticationException;
        $this->journal->record($throttled ? AccessEvent::LoginThrottled : AccessEvent::LoginFailure, null, $identifier);
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $user = $event->getToken()?->getUser();
        $this->journal->record(AccessEvent::Logout, $user instanceof Utilisateur ? $user->getId() : null);
    }

    private function identifierOf(LoginFailureEvent $event): ?string
    {
        $request = $event->getRequest();
        $value = 'json' === $request->getContentTypeFormat()
            ? ($request->toArray()['email'] ?? null)
            : $request->request->get('_username');

        return is_string($value) ? $value : null;
    }
}
