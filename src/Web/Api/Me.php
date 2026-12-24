<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;
use App\Acces\Domain\Grant;

/**
 * GET /api/me, and the answer of POST /api/login (api.md, "Authentification"). The rights are
 * read from the access policy, never restated here.
 *
 * Properties are snake_case on purpose: they are the names of the JSON contract.
 */
#[ApiResource(
    shortName: 'Me',
    operations: [
        new Get(uriTemplate: '/me', description: 'Profil courant et droits effectifs.'),
        new Post(
            uriTemplate: '/login',
            status: 200,
            description: 'Ouvre une session (cookie HttpOnly). 401 si les identifiants sont invalides, 429 après trop de tentatives.',
            input: LoginCredentials::class,
            processor: LoginFallbackProcessor::class,
            read: false,
        ),
    ],
    provider: PortfolioProvider::class,
    // A masked total or a director without collaborator id must say so: null stays in the JSON.
    normalizationContext: ['skip_null_values' => false],
)]
final class Me
{
    /**
     * @param array{projets_visibles: string, cout_journalier: bool, finances_entite: bool} $droits
     */
    public function __construct(
        public string $id,
        public string $role,
        public ?string $collaborateur_id,
        public array $droits,
    ) {}

    public static function fromActor(Actor $actor, AccessPolicy $policy): self
    {
        $visibility = $policy->grant($actor->role, Action::ProjectView);

        return new self($actor->userId, $actor->role->value, $actor->collaboratorId, [
            'projets_visibles' => Grant::All === $visibility ? 'tous' : (Grant::Own === $visibility ? 'les_siens' : 'aucun'),
            'cout_journalier' => Grant::None !== $policy->grant($actor->role, Action::DailyCostView),
            'finances_entite' => Grant::None !== $policy->grant($actor->role, Action::EntityFinanceView),
        ]);
    }
}
