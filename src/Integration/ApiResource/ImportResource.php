<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\Integration\Entity\Import;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * FR-024, FR-026: report of one import, as architecture/api.md describes it.
 *
 * Reading it is a plain GET; sending a file is a multipart POST handled by ImportProcessor,
 * which answers 200 with the same report ("l'import n'est jamais partiellement silencieux").
 */
#[ApiResource(
    shortName: 'Import',
    formats: ['json' => ['application/json']],
    description: 'Import d\'un fichier CSV : lignes lues, créées, mises à jour, rejetées, et lignes absentes signalées.',
    operations: [
        new Post(
            uriTemplate: '/imports',
            status: 200,
            deserialize: false,
            inputFormats: ['multipart' => ['multipart/form-data']],
            processor: ImportProcessor::class,
            openapi: new Operation(
                summary: 'Dépose un fichier CSV et l\'importe (FR-026).',
                description: 'Les lignes en erreur sont rejetées et listées avec leur numéro ; les autres sont importées. Rejouer le même fichier met à jour sans créer de doublon. Un import ne supprime rien : les lignes disparues sont signalées.',
                requestBody: new RequestBody(
                    required: true,
                    content: new \ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'required' => ['fichier', 'type'],
                                'properties' => [
                                    'fichier' => ['type' => 'string', 'format' => 'binary', 'description' => 'CSV UTF-8, séparateur « ; », 5 Mo au plus.'],
                                    'type' => ['type' => 'string', 'enum' => ['collaborateurs', 'projets', 'temps'], 'description' => 'Nature du fichier, qui détermine ses colonnes et sa clé d\'unicité (docs/03).'],
                                ],
                            ],
                            'example' => ['fichier' => '(contenu de temps.csv)', 'type' => 'temps'],
                        ],
                    ]),
                ),
            ),
        ),
        new Get(
            uriTemplate: '/imports/{id}',
            provider: ImportProvider::class,
            openapi: new Operation(summary: 'Date, auteur, lignes et rejets d\'un import (FR-024).'),
        ),
    ],
)]
final class ImportResource
{
    /**
     * @param list<array{ligne: int, motif: string}> $rejets
     * @param list<array{cle: string, motif: string}> $lignesAbsentesSignalees
     */
    public function __construct(
        #[ApiProperty(identifier: true, example: 'IMP-0042')]
        public string $id,
        #[ApiProperty(example: 'temps.csv')]
        public string $fichier,
        #[ApiProperty(example: 'temps')]
        public string $type,
        #[SerializedName('importe_le')]
        public \DateTimeImmutable $importeLe,
        #[SerializedName('auteur_id')]
        #[ApiProperty(example: 'U09')]
        public string $auteurId,
        #[SerializedName('lignes_lues')]
        public int $lignesLues,
        #[SerializedName('lignes_creees')]
        public int $lignesCreees,
        #[SerializedName('lignes_mises_a_jour')]
        public int $lignesMisesAJour,
        #[SerializedName('lignes_rejetees')]
        public int $lignesRejetees,
        #[ApiProperty(
            description: 'Lignes rejetées, avec leur numéro (l\'en-tête est la ligne 1) et leur motif. Un doublon exact et un identifiant inconnu y figurent aussi.',
            schema: ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['ligne' => ['type' => 'integer'], 'motif' => ['type' => 'string']]]],
            example: [['ligne' => 118, 'motif' => 'Colonne « semaine_du » : date invalide « 2026-13-45 » (AAAA-MM-JJ attendu).']],
        )]
        public array $rejets,
        #[SerializedName('lignes_absentes_signalees')]
        #[ApiProperty(
            description: 'Clés présentes au précédent import du même type et absentes de celui-ci. Rien n\'est supprimé.',
            schema: ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['cle' => ['type' => 'string'], 'motif' => ['type' => 'string']]]],
            example: [['cle' => 'T-0311', 'motif' => 'La ligne « T-0311 » figurait au précédent import et manque à celui-ci. Elle reste en base : un import ne supprime rien.']],
        )]
        public array $lignesAbsentesSignalees,
    ) {}

    public static function fromImport(Import $import): self
    {
        return new self(
            $import->reference(),
            $import->fileName,
            $import->type,
            $import->importedAt,
            $import->authorId,
            $import->linesRead,
            $import->linesCreated,
            $import->linesUpdated,
            $import->linesRejected,
            array_map(static fn($f): array => ['ligne' => (int) $f->line, 'motif' => $f->reason], $import->rejections()),
            array_map(static fn($f): array => ['cle' => (string) $f->rowKey, 'motif' => $f->reason], $import->absences()),
        );
    }
}
