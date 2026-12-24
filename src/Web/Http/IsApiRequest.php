<?php

declare(strict_types=1);

namespace App\Web\Http;

use Symfony\Component\HttpFoundation\Request;

/** The one rule that tells an API request from a screen request. */
final class IsApiRequest
{
    public static function check(Request $request): bool
    {
        return '/api' === $request->getPathInfo() || str_starts_with($request->getPathInfo(), '/api/');
    }
}
