<?php

declare(strict_types=1);

namespace App\Web\Http;

use App\Acces\Domain\Decision;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * RFC 9457 problem documents (which obsoletes RFC 7807: same media type, same members) with the project's error types (api.md, "Codes d'erreur").
 * A refusal carries no detail and no instance: nothing that could tell a hidden project from an
 * absent one.
 */
final class ProblemResponse
{
    public static function forDecision(Decision $decision): JsonResponse
    {
        return match ($decision) {
            Decision::Unauthenticated => self::create(401, '/erreurs/identifiants-invalides', 'Authentification requise'),
            Decision::Forbidden => self::create(403, '/erreurs/acces-refuse', 'Accès refusé'),
            Decision::NotFound, Decision::Allowed => self::create(404, '/erreurs/introuvable', 'Introuvable'),
        };
    }

    /** @param array<string, scalar> $extra */
    public static function create(int $status, string $type, string $title, array $extra = []): JsonResponse
    {
        $response = new JsonResponse(['type' => $type, 'title' => $title, 'status' => $status, ...$extra], $status);
        $response->headers->set('Content-Type', 'application/problem+json');

        return $response;
    }
}
