<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

use ApiPlatform\OpenApi\Model\Response;

/**
 * The errors of architecture/api.md ("Codes d'erreur"), as RFC 9457 `application/problem+json`
 * documents. The examples are the bodies the API really answers: ContractExamplesTest compares them.
 */
final class ErrorCatalog
{
    private const array ENTRIES = [
        400 => ['/erreurs/requete-invalide', 'Requête invalide', 'Requête illisible ou incomplète.'],
        401 => ['/erreurs/identifiants-invalides', 'Authentification requise', 'Aucune session ouverte, ou identifiants invalides.'],
        403 => ['/erreurs/acces-refuse', 'Accès refusé', 'Session valide, mais l\'opération est réservée à un autre profil.'],
        404 => ['/erreurs/introuvable', 'Introuvable', 'La ressource n\'existe pas, ou n\'est pas visible pour ce profil : les deux cas ont la même réponse.'],
        409 => ['/erreurs/conflit', 'Conflit de saisie', 'La ressource a été modifiée entre-temps : rien n\'a été écrasé, relire la valeur enregistrée avant de saisir à nouveau.'],
        422 => ['/erreurs/validation', 'Données refusées', 'Données refusées, avec une violation par champ. Rien n\'est enregistré.'],
        429 => ['/erreurs/trop-de-tentatives', 'Trop de tentatives', 'Trop de connexions échouées : attendre `retry_after` secondes.'],
    ];

    /** @return array<string, mixed> */
    public static function example(int $status, ?string $title = null): array
    {
        [$type, $defaultTitle] = self::ENTRIES[$status];
        $example = ['type' => $type, 'title' => $title ?? $defaultTitle, 'status' => $status];

        return match ($status) {
            422 => $example + ['violations' => [['propertyPath' => 'fichier', 'message' => 'Le fichier est obligatoire.', 'code' => null]], 'detail' => 'fichier: Le fichier est obligatoire.'],
            429 => $example + ['retry_after' => 900],
            default => $example,
        };
    }

    public static function knows(int $status): bool
    {
        return isset(self::ENTRIES[$status]);
    }

    public static function response(int $status, ?string $title = null): Response
    {
        return new Response(self::ENTRIES[$status][2], new \ArrayObject(['application/problem+json' => [
            'schema' => ['$ref' => '#/components/schemas/Probleme'],
            'example' => self::example($status, $title),
        ]]));
    }
}
