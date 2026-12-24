<?php

declare(strict_types=1);

namespace App\Web\Security;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Security\ActorFactory;
use App\Web\Api\Me;
use App\Web\Http\ProblemResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/** Answers of POST /api/login: the profile and rights on success, a problem document otherwise. */
final readonly class ApiLoginHandler implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(private ActorFactory $actors, private AccessPolicy $policy) {}

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $actor = $this->actors->fromUser($token->getUser());
        if (null === $actor) {
            return ProblemResponse::create(401, '/erreurs/identifiants-invalides', 'Identifiants invalides');
        }

        return new JsonResponse(Me::fromActor($actor, $this->policy));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            $value = $exception->getMessageData()['%minutes%'] ?? 15;
            $minutes = is_numeric($value) ? (int) $value : 15;

            return ProblemResponse::create(429, '/erreurs/trop-de-tentatives', 'Trop de tentatives', ['retry_after' => $minutes * 60]);
        }

        // Same answer for an unknown account and a wrong password: no user enumeration.
        return ProblemResponse::create(401, '/erreurs/identifiants-invalides', 'Identifiants invalides');
    }
}
