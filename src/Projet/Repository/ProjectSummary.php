<?php

declare(strict_types=1);

namespace App\Projet\Repository;

/** A project as stored (projets.csv), without any calculated indicator. */
final readonly class ProjectSummary
{
    public function __construct(
        public string $id,
        public string $nom,
        public string $client,
        public string $type,
        public string $chefDeProjetId,
        public ?float $joursVendus,
        public float $montantContrat,
        public string $statut,
        public string $prochainJalon,
        public string $dateJalon,
    ) {}
}
