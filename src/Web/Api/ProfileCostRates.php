<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/** GET /api/couts-profils: the daily cost by profile, the most sensitive figure, director only. */
#[ApiResource(
    shortName: 'CoutsProfils',
    operations: [new Get(uriTemplate: '/couts-profils', description: 'Coût journalier par profil. Directeur seulement : 403 pour un chef de projet.')],
    provider: PortfolioProvider::class,
)]
final class ProfileCostRates
{
    /** @param list<array{profil: string, cout_journalier: float, valable_a_partir_du: string}> $profils */
    public function __construct(public array $profils) {}
}
