<?php

declare(strict_types=1);

namespace App\Web\Security;

use App\Acces\Domain\Decision;
use App\Web\Http\IsApiRequest;
use App\Web\Http\ProblemResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/** What an unauthenticated request receives: 401 problem for the API, the login form for screens. */
final readonly class LoginEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(private UrlGeneratorInterface $urls) {}

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (IsApiRequest::check($request)) {
            return ProblemResponse::forDecision(Decision::Unauthenticated);
        }

        return new RedirectResponse($this->urls->generate('app_login'));
    }
}
