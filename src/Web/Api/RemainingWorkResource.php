<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;

/**
 * PUT /api/projets/{id}/lots/{lot}/reste-a-faire (US-011). Same service, hence the same rights,
 * the same refusals and the same messages as the project sheet's form. The body is read by hand
 * (deserialize: false) so every refusal is the French one of the domain, not a serializer's.
 */
#[ApiResource(
    shortName: 'ResteAFaire',
    operations: [
        new Put(
            uriTemplate: '/projets/{id}/lots/{lot}/reste-a-faire',
            uriVariables: ['id', 'lot'],
            status: 200,
            deserialize: false,
            read: false,
            processor: RemainingWorkProcessor::class,
            openapi: new Operation(
                summary: 'Saisit le reste à faire d\'un lot.',
                requestBody: new RequestBody(
                    required: true,
                    content: new \ArrayObject([
                        'application/json' => [
                            'schema' => [
                                'type' => 'object',
                                'required' => ['jours'],
                                'properties' => [
                                    'jours' => ['type' => 'number', 'minimum' => 0, 'maximum' => 99999.99, 'description' => 'Jours restant à faire sur le lot : zéro ou plus, deux décimales au plus.'],
                                    'valeur_precedente' => ['type' => 'number', 'nullable' => true, 'description' => 'Ce que le lot valait pour la date du jour quand vous l\'avez lu, null s\'il n\'avait pas de saisie ce jour-là. Si le lot vaut autre chose, la saisie est refusée en conflit.'],
                                ],
                            ],
                        ],
                    ]),
                ),
            ),
        ),
    ],
)]
final class RemainingWorkResource
{
    /** @param array<string, mixed> $indicateurs the project's figures and calculated status, recalculated after the entry */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        #[ApiProperty(identifier: true)]
        public string $lot,
        public string $date_saisie,
        public float $jours,
        public string $auteur_id,
        public array $indicateurs,
    ) {}
}
