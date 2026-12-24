<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Domain\Action;
use App\Acces\Http\AccessGate;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectIndicators;
use App\Projet\Repository\ProjectReadRepository;

/**
 * The single entry point to the project indicators: the screens and GET /api/projets/{id} both
 * call it, so they cannot diverge (US-005, NFR-010). Nothing is stored: the figures are calculated
 * at each read (ADR-03). It holds no formula; those live in Pilotage.
 */
final readonly class ProjectIndicatorsService
{
    public function __construct(
        private AccessGate $gate,
        private ProjectReadRepository $projects,
        private ProjectFactsRepository $facts,
        private ProjectCalculator $calculator,
    ) {}

    public function forProject(string $projectId): ProjectIndicators
    {
        $project = $this->projects->find($projectId);
        $facts = null === $project ? null : $this->facts->find($projectId);
        if (null === $project || null === $facts) {
            $this->gate->missingProject();
        }
        // Margins reveal costs: the right to see them is checked in addition to the right to see the project.
        $this->gate->authorize(Action::ProjectMarginView, $project->chefDeProjetId);

        return $this->calculator->calculate($facts);
    }
}
