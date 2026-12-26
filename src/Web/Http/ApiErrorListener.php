<?php

declare(strict_types=1);

namespace App\Web\Http;

use ApiPlatform\Metadata\Exception\ProblemExceptionInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Acces\Http\AccessRefusedException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * RFC 9457 for every error of the API except refusals and field validations, which render themselves: an unknown path, a method
 * not allowed, an unreadable body, an unexpected failure. Without it these answered an HTML page,
 * or a document carrying the exception's message and, in debug mode, its stack trace (rule 11, A10).
 *
 * The message of the exception is never copied: it names internals ("No route found for ...").
 * The failure itself is already logged by the framework, with its trace, before this runs.
 *
 * Priority: after the framework's logger (0) and the access refusals (10), before API Platform's
 * own error rendering (-96), which would add the trace.
 */
final readonly class ApiErrorListener
{
    private const array TYPES = [
        400 => ['/erreurs/requete-invalide', 'Requête invalide'],
        404 => ['/erreurs/introuvable', 'Introuvable'],
        405 => ['/erreurs/methode-non-autorisee', 'Méthode non autorisée'],
    ];
    private const array FALLBACK = ['/erreurs/erreur-interne', 'Erreur interne'];

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: -50)]
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!IsApiRequest::check($event->getRequest()) || $exception instanceof AccessRefusedException || $exception instanceof ValidationException) {
            return;
        }
        $event->setResponse($exception instanceof ProblemExceptionInterface ? $this->ownProblem($exception) : $this->problemFor($exception));
    }

    /** An error a module raised on purpose, with the French message it wrote for the client (NFR-025). */
    private function ownProblem(ProblemExceptionInterface $exception): Response
    {
        return ProblemResponse::create($exception->getStatus() ?? Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getType(), $exception->getTitle() ?? self::FALLBACK[1], ['detail' => (string) $exception->getDetail()]);
    }

    private function problemFor(\Throwable $exception): Response
    {
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : Response::HTTP_INTERNAL_SERVER_ERROR;
        [$type, $title] = self::TYPES[$status] ?? ($status < 500 ? self::TYPES[400] : self::FALLBACK);
        $response = ProblemResponse::create($status, $type, $title);
        if ($exception instanceof HttpExceptionInterface) {
            $response->headers->add($exception->getHeaders());
        }

        return $response;
    }
}
