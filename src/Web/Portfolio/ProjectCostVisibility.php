<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Domain\Action;
use App\Acces\Http\AccessGate;
use App\Acces\Masking\CostTotalMasker;
use App\Acces\Masking\MaskedTotal;

/**
 * Whether the costs of a project may be shown to the person reading it (US-006, NFR-006). The
 * decision belongs to CostTotalMasker, the same one the API uses for GET /api/couts/total; this only
 * hands it the people and profiles behind the project's consumed cost. A cost shown in euros next to
 * its days gives the daily cost back, so the calculation shows all its costs or none.
 */
final readonly class ProjectCostVisibility
{
    public function __construct(
        private AccessGate $gate,
        private ProjectFactsRepository $facts,
        private CostTotalMasker $masker,
    ) {}

    public function consumedCost(string $projectId, string $ownerId): MaskedTotal
    {
        $actor = $this->gate->authorize(Action::ProjectMarginView, $ownerId);

        return $this->masker->mask($actor, $this->facts->costContributions($projectId));
    }
}
