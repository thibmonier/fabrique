<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Integration\Import\ImportHistory;
use App\Shared\ReferenceDate;

/**
 * What the project sheet reads (US-010). Rights and figures come from the services the API uses
 * (PortfolioService, ProjectStatusService), so screen and API cannot diverge (FR-014).
 */
final readonly class ProjectSheetService
{
    public function __construct(
        private PortfolioService $portfolio,
        private ProjectStatusService $statuses,
        private ImportHistory $imports,
        private ReferenceDate $referenceDate,
        private ProjectCostVisibility $costs,
        private ProjectSheetBuilder $builder,
    ) {}

    public function forProject(string $id): ProjectSheet
    {
        $project = $this->portfolio->project($id);
        $lastImport = $this->imports->latest(1)[0] ?? null;

        return $this->builder->build($project, $this->statuses->forProject($id), $this->costs->consumedCost($id, $project->chefDeProjetId), $lastImport?->importedAt, $this->referenceDate->value);
    }
}
