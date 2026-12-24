<?php

declare(strict_types=1);

namespace App\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Login screen. The form is processed by the firewall (form_login); this controller only
 * displays it, with an error message that never says whether the account exists.
 */
final class LoginController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function __invoke(Request $request, AuthenticationUtils $utils): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        return $this->render('acces/connexion.html.twig', [
            'error' => $this->messageFor($utils->getLastAuthenticationError()),
            'last_email' => $utils->getLastUsername(),
            'expired' => $this->expiredMessages($request),
        ]);
    }

    /** @return list<string> */
    private function expiredMessages(Request $request): array
    {
        $session = $request->hasSession() ? $request->getSession() : null;
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return [];
        }

        return array_values(array_filter($session->getFlashBag()->get('session_expiree'), is_string(...)));
    }

    private function minutesOf(TooManyLoginAttemptsAuthenticationException $error): int
    {
        $minutes = $error->getMessageData()['%minutes%'] ?? 15;

        return is_numeric($minutes) ? (int) $minutes : 15;
    }

    private function messageFor(?AuthenticationException $error): ?string
    {
        if (null === $error) {
            return null;
        }
        if ($error instanceof TooManyLoginAttemptsAuthenticationException) {
            $minutes = $this->minutesOf($error);

            return sprintf('Trop de tentatives de connexion. Réessayez dans %d minute%s.', $minutes, $minutes > 1 ? 's' : '');
        }
        if ($error instanceof InvalidCsrfTokenException) {
            return 'Le formulaire a expiré. Réessayez.';
        }

        return 'Identifiants invalides.';
    }
}
