<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\QueryParameter;
use App\Integration\Import\AnomalyReport;
use App\Integration\Import\FindingLevel;

/**
 * INT-01, FR-023: GET /api/anomalies?import=IMP-0042, the anomaly report of one import. The screen of
 * the report reads the same AnomalyReport, so the two channels cannot disagree.
 */
#[ApiResource(
    shortName: 'Anomalies',
    operations: [
        new Get(
            uriTemplate: '/anomalies',
            description: 'Les anomalies d\'un import : type, niveau, ligne ou clé, et message qui nomme la donnée à corriger.',
            parameters: [
                'import' => new QueryParameter(description: 'Référence de l\'import dont on veut le rapport, par exemple `IMP-0042`. Obligatoire : sans lui, 400.', schema: ['type' => 'string', 'example' => 'IMP-0042']),
            ],
        ),
    ],
    provider: AnomalyProvider::class,
)]
final class AnomalyList
{
    /**
     * @param list<array{type: string, niveau: string, ligne: ?int, cle: ?string, message: string}>   $membres
     * @param list<array{type: string, libelle: string, niveau: string, nombre: int}> $par_type
     */
    public function __construct(
        public string $import,
        public string $fichier,
        public string $type,
        public int $total,
        public int $bloquantes,
        public int $tolerees,
        public array $par_type,
        public array $membres,
    ) {}

    public static function fromReport(AnomalyReport $report): self
    {
        return new self(
            $report->reference,
            $report->fileName,
            $report->fileType,
            $report->total(),
            $report->count(FindingLevel::Blocking),
            $report->count(FindingLevel::Tolerated),
            array_map(static fn($g): array => ['type' => $g->type->value, 'libelle' => $g->type->label(), 'niveau' => $g->type->level()->value, 'nombre' => $g->count()], $report->groups()),
            array_map(static fn($f): array => ['type' => $f->type->value, 'niveau' => $f->level()->value, 'ligne' => $f->line, 'cle' => $f->key, 'message' => $f->message], $report->findings),
        );
    }
}
