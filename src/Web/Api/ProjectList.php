<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\QueryParameter;

/**
 * GET /api/projets. A project manager receives only their own projects, and `totaux` covers
 * exactly the projects of `total`: the filter is applied before the sums, never after.
 */
#[ApiResource(
    shortName: 'Projets',
    operations: [
        new Get(
            uriTemplate: '/projets',
            description: 'Les projets visibles : les siens pour un chef de projet, tous pour le directeur.',
            parameters: [
                'page' => new QueryParameter(description: 'Numéro de page, à partir de 1.', schema: ['type' => 'integer', 'minimum' => 1, 'default' => 1]),
                'q' => new QueryParameter(description: 'Recherche par nom de projet ou client, comme le champ de la barre du haut. Elle restreint la liste visible, jamais ne l\'élargit ; `total` et `totaux` suivent les lignes retournées.', schema: ['type' => 'string']),
                'tri' => new QueryParameter(description: 'Ordre de la liste : `derive` (dérive décroissante, par défaut ; une dérive non calculable vient en dernier) ou `jalon` (date du prochain jalon). Une autre valeur est refusée (400).', schema: ['type' => 'string', 'enum' => ['derive', 'jalon'], 'default' => 'derive']),
                'par_page' => new QueryParameter(description: 'Taille de page (25 par défaut, 100 au plus).', schema: ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25]),
            ],
        ),
    ],
    provider: PortfolioProvider::class,
)]
final class ProjectList
{
    /**
     * @param list<ProjectView>                                 $membres
     * @param array{jours_vendus: float, montant_contrat: float} $totaux
     */
    public function __construct(
        public array $membres,
        public int $total,
        public int $page,
        public int $par_page,
        public array $totaux,
    ) {}
}
