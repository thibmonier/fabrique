<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Projet\Repository\ProjectSummary;

/** GET /api/projets/{id}. Not found and not visible are the same 404 (api.md). */
#[ApiResource(
    shortName: 'Projet',
    operations: [new Get(uriTemplate: '/projets/{id}', description: 'Un projet. 404 si le projet n\'existe pas ou n\'est pas le vôtre.')],
    provider: PortfolioProvider::class,
)]
final class ProjectView
{
    /**
     * @param array{libelle: string, date: string} $prochain_jalon
     * @param array<string, mixed>|null $indicateurs calculated at read time; only on the single-project answer
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $nom,
        public string $client,
        public string $type,
        public string $chef_de_projet_id,
        public ?float $jours_vendus,
        public float $montant_contrat,
        public string $statut,
        public array $prochain_jalon,
        public ?array $indicateurs = null,
    ) {}

    /** @param array<string, mixed>|null $indicators */
    public static function fromSummary(ProjectSummary $p, ?array $indicators = null): self
    {
        return new self($p->id, $p->nom, $p->client, $p->type, $p->chefDeProjetId, $p->joursVendus, $p->montantContrat, $p->statut, ['libelle' => $p->prochainJalon, 'date' => $p->dateJalon], $indicators);
    }
}
