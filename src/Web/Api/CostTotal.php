<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\QueryParameter;

/**
 * GET /api/couts/total (NFR-006). Σ jours × coût du profil over the visible projects, narrowed by
 * the filters. When the filtered total would reveal one person's cost, `montant` is null,
 * `masque` is true and `motif` says why.
 */
#[ApiResource(
    shortName: 'TotalCout',
    operations: [
        new Get(
            uriTemplate: '/couts/total',
            description: 'Total du coût des jours passés, masqué s\'il permettrait de déduire le coût d\'une personne.',
            parameters: [
                'projet' => new QueryParameter(description: 'Identifiant d\'un projet.'),
                'site' => new QueryParameter(description: 'Site des collaborateurs.'),
                'profil' => new QueryParameter(description: 'Profil des collaborateurs.'),
                'collaborateur' => new QueryParameter(description: 'Identifiant d\'un collaborateur.'),
            ],
        ),
    ],
    provider: PortfolioProvider::class,
    // A masked total or a director without collaborator id must say so: null stays in the JSON.
    normalizationContext: ['skip_null_values' => false],
)]
final class CostTotal
{
    public function __construct(
        public ?float $montant,
        public bool $masque,
        public ?string $motif,
        public float $jours,
    ) {}
}
