<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * GET /api/projets/{id}/echeances. The same figures and the same rights as the screen: both read
 * BillingScheduleRepository. A project that is not yours answers the same 404 as one that does not exist.
 */
#[ApiResource(
    shortName: 'Echeancier',
    operations: [new Get(uriTemplate: '/projets/{id}/echeances', description: 'L\'échéancier d\'un projet. 404 si le projet n\'existe pas ou n\'est pas le vôtre.')],
    provider: PortfolioProvider::class,
)]
final class BillingScheduleResource
{
    /**
     * @param list<array<string, mixed>> $echeances
     * @param array<string, mixed> $ca_produit
     * @param array<string, mixed> $reste_a_facturer
     * @param array<string, mixed> $facture_d_avance
     * @param ?array<string, mixed> $alerte the "échéance non facturée" criterion with its value and its threshold, or null when none is crossed
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public array $echeances,
        public float $facture,
        public array $ca_produit,
        public array $reste_a_facturer,
        public array $facture_d_avance,
        public ?array $alerte,
    ) {}
}
