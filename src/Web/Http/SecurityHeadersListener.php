<?php

declare(strict_types=1);

namespace App\Web\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Mandatory response headers of rule 11 (TASK-029), set on every response, errors included.
 * They live in the application, not only in the Caddyfile, so they can be tested and so they
 * hold wherever the application is served from.
 */
final class SecurityHeadersListener
{
    private const STRICT_CSP = "default-src 'none'; script-src 'self'%s; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'";

    /**
     * Swagger UI of API Platform needs inline script and style: only the HTML documentation page
     * gets this looser policy. shortcut: replace by nonces or by serving the OpenAPI file to a
     * static viewer.
     */
    private const DOCS_CSP = "default-src 'none'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'";

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -10)]
    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;
        $isDocs = str_starts_with($request->getPathInfo(), '/api/docs');

        $nonce = CspNonce::of($request);
        $strict = sprintf(self::STRICT_CSP, null === $nonce ? '' : sprintf(" 'nonce-%s'", $nonce));
        $headers->set('Content-Security-Policy', $isDocs ? self::DOCS_CSP : $strict);
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Embedder-Policy', 'require-corp');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        if (IsApiRequest::check($request) || $request->hasSession()) {
            // Pages and data depend on who is logged in: no shared or browser cache keeps them.
            $headers->set('Cache-Control', 'no-store, private');
        }
    }
}
