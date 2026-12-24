<?php

declare(strict_types=1);

namespace App\Web\Http;

use App\Acces\Domain\Decision;
use App\Acces\Http\AccessRefusedException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * Turns a refusal of the access gate into the answer of the channel it came through: a problem
 * document for the API, a page (or the login form) for the screen. Same decision, same status.
 */
final readonly class RefusalListener
{
    public function __construct(private UrlGeneratorInterface $urls, private Environment $twig) {}

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof AccessRefusedException) {
            return;
        }
        $isApi = IsApiRequest::check($event->getRequest());
        $event->setResponse($isApi ? ProblemResponse::forDecision($exception->decision) : $this->screen($exception->decision));
    }

    private function screen(Decision $decision): Response
    {
        if (Decision::Unauthenticated === $decision) {
            return new RedirectResponse($this->urls->generate('app_login'));
        }
        $status = $decision->httpStatus();
        $message = 404 === $status ? 'Cette page est introuvable.' : 'Vous n\'avez pas accès à cette page.';

        return new Response($this->twig->render('acces/erreur.html.twig', ['status' => $status, 'message' => $message]), $status);
    }
}
