<?php

declare(strict_types=1);

namespace App\Web\Http;

use App\Acces\Domain\Action;
use App\Acces\Domain\Decision;
use App\Acces\Http\AccessGate;
use App\Acces\Http\AccessRefusedException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Puts the import screen (`/import…`) and the import API (`/api/imports…`, `/api/anomalies`) behind the access gate,
 * with the same rule for both: Action::ImportData. It sits here, not in src/Integration, so the
 * rights stay decided in one place (CLAUDE.md rule 5) and the import code carries no check of its own.
 *
 * It also refuses a cross-origin write: a browser always sends Origin (or Referer) on a form POST,
 * so the screen's upload must come from this site. The session cookie is SameSite=Lax as well.
 * shortcut: origin check instead of a per-form token, because the form template belongs to
 * Integration; add `csrf_token('import')` to the form when that module is next touched.
 */
final readonly class ImportAccessListener
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private AccessGate $gate) {}

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 6)]
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !self::isImportPath($request->getPathInfo())) {
            return;
        }
        $this->gate->authorize(Action::ImportData);
        if (!in_array($request->getMethod(), self::SAFE_METHODS, true) && !self::isSameOrigin($request)) {
            throw new AccessRefusedException(Decision::Forbidden);
        }
    }

    public static function isImportPath(string $path): bool
    {
        return str_starts_with($path, '/import') || str_starts_with($path, '/api/imports') || str_starts_with($path, '/api/anomalies');
    }

    private static function isSameOrigin(Request $request): bool
    {
        $source = $request->headers->get('Origin') ?? $request->headers->get('Referer');
        if (null === $source) {
            // Browsers always send one of them on a form POST; a bare API client may not.
            return IsApiRequest::check($request);
        }

        return parse_url($source, PHP_URL_HOST) === $request->getHost();
    }
}
