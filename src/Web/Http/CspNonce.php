<?php

declare(strict_types=1);

namespace App\Web\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * One nonce per request, so the importmap AssetMapper writes inline may run while every other
 * inline script stays forbidden. 'unsafe-inline' would have opened the door to all of them.
 *
 * The value is held on the Request, not on this service: under FrankenPHP a service outlives the
 * request, and a nonce reused from one visitor to the next protects nothing.
 */
final class CspNonce
{
    private const ATTRIBUTE = '_csp_nonce';

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 256)]
    public function __invoke(RequestEvent $event): void
    {
        $event->getRequest()->attributes->set(self::ATTRIBUTE, base64_encode(random_bytes(16)));
    }

    public static function of(Request $request): ?string
    {
        $nonce = $request->attributes->get(self::ATTRIBUTE);

        return is_string($nonce) ? $nonce : null;
    }
}
