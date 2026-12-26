<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Projet\Repository\ProjectSummary;

/** The projects an actor may see, with totals computed over exactly those projects. */
final readonly class VisibleProjects
{
    /** @param list<ProjectSummary> $projects */
    public function __construct(
        public array $projects,
        public float $soldDays,
        public float $contractAmount,
    ) {}

    /**
     * The search of the shared top bar (docs/04), by project name or client. It is applied to what
     * the actor may already see and never before, so it can only narrow the list. The totals follow
     * the rows: a total under a filtered table is read as that table's total, and a figure matching
     * no visible row would mislead. The screen and the API both call it (US-034, FR-027).
     */
    public function matching(string $query): self
    {
        $query = trim($query);
        if ('' === $query) {
            return $this;
        }
        $kept = array_values(array_filter(
            $this->projects,
            static fn(ProjectSummary $p): bool => false !== mb_stripos($p->nom, $query) || false !== mb_stripos($p->client, $query),
        ));

        return new self(
            $kept,
            array_sum(array_map(static fn(ProjectSummary $p): float => $p->joursVendus ?? 0.0, $kept)),
            array_sum(array_map(static fn(ProjectSummary $p): float => $p->montantContrat, $kept)),
        );
    }
}
