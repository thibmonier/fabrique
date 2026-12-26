<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * GET /api/accueil/chef-de-projet. The same alerts, actions and figures as the home screen, for the
 * same scope: both read HomeAlertsService, WeeklyTodoService and HomeFiguresService, which apply
 * the actor's rights before anything else (CLAUDE.md rule 5).
 */
#[ApiResource(
    shortName: 'Accueil',
    operations: [new Get(uriTemplate: '/accueil/chef-de-projet', description: 'L\'accueil du chef de projet : alertes classées, actions de la semaine et indicateurs. Un chef de projet ne reçoit que ses projets.')],
    provider: HomeProvider::class,
)]
final class HomeResource
{
    /**
     * @param array{total: int, masquees: int, liste: string, membres: list<array<string, mixed>>} $alertes
     * @param list<array<string, mixed>> $a_faire
     * @param list<array{cle: string, libelle: string, valeur: ?string, sous_ligne: string}> $indicateurs
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $titre,
        public string $date_reference,
        public int $nombre_projets,
        public array $alertes,
        public array $a_faire,
        public array $indicateurs,
    ) {}
}
