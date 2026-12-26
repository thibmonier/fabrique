<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * GET /api/projets/{id}/staffing. The same figures, scope and absence rule as the screen: both
 * read StaffingService. A person's absence is a number of days; no reason exists to expose (NFR-007).
 */
#[ApiResource(
    shortName: 'Staffing',
    operations: [new Get(uriTemplate: '/projets/{id}/staffing', description: 'Le staffing prévu d\'un projet sur huit semaines, ferme et provisoire distingués, avec le besoin non couvert. 404 si le projet n\'existe pas ou n\'est pas le vôtre.')],
    provider: StaffingProvider::class,
)]
final class StaffingResource
{
    /**
     * @param list<array{semaine_du: string, ferme: float, provisoire: float, besoin: float, non_couvert: float, par_profil: list<array{profil: string, besoin: float, affecte: float, non_couvert: float}>}> $semaines
     * @param list<array{collaborateur_id: string, nom: string, profil: string, semaines: list<array{semaine_du: string, ferme: float, provisoire: float, absence: float}>}>                              $equipe
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projet,
        public array $semaines,
        public array $equipe,
        public bool $vide,
    ) {}
}
