<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Http\AccessGate;
use App\Acces\Masking\CostContribution;
use App\Acces\Masking\CostTotalMasker;
use App\Finance\Cost\CostFilter;
use App\Finance\Cost\CostLine;
use App\Finance\Cost\CostLineRepository;
use App\Projet\Repository\ProjectReadRepository;
use App\Projet\Repository\ProjectSummary;

/**
 * What screens, API and (later) exports read. Each method starts with the access gate, so a
 * channel cannot reach data without the same rights check as the others (CLAUDE.md rule 5).
 */
final readonly class PortfolioService
{
    public function __construct(
        private AccessGate $gate,
        private AccessPolicy $policy,
        private ProjectReadRepository $projects,
        private CostLineRepository $costs,
        private CostTotalMasker $masker,
    ) {}

    public function visibleProjects(): VisibleProjects
    {
        $actor = $this->gate->authorize(Action::ProjectView);
        $owners = $this->policy->visibleOwners($actor);
        $totals = $this->projects->totalsVisible($owners);

        return new VisibleProjects($this->projects->findVisible($owners), $totals['sold_days'], $totals['contract_amount']);
    }

    public function project(string $id): ProjectSummary
    {
        $project = $this->projects->find($id);
        if (null === $project) {
            $this->gate->missingProject();
        }
        $this->gate->authorize(Action::ProjectView, $project->chefDeProjetId);

        return $project;
    }

    /** @return list<array{profil: string, cout_journalier: float, valable_a_partir_du: string}> */
    public function dailyCostRates(): array
    {
        $this->gate->authorize(Action::DailyCostView);

        return $this->costs->currentRates();
    }

    public function costTotal(CostFilter $filter): CostTotalResult
    {
        $actor = $this->gate->authorize(Action::ProjectMarginView);
        $ids = null === $filter->projectId
            ? $this->projects->visibleIds($this->policy->visibleOwners($actor))
            : [$this->project($filter->projectId)->id];
        $lines = $this->costs->lines($ids, $filter);
        $contributions = array_map(static fn(CostLine $l): CostContribution => new CostContribution($l->collaboratorId, $l->profile, $l->days, $l->costCents), $lines);

        return new CostTotalResult($this->masker->mask($actor, $contributions), array_sum(array_map(static fn(CostLine $l): float => $l->days, $lines)));
    }
}
