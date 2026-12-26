<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Projet\Repository\ProjectSummary;

/**
 * Assembles the list of projects: the visible ones first (the rights come before the sort, never
 * after), then each one's calculated status, which carries its figures. Every rule is called, none
 * is written here (CLAUDE.md, one rule in one place).
 *
 * shortcut: one calculation per project, twelve at most in the prototype; batch the reads when a
 * portfolio outgrows that (NFR performance, ADR-03).
 */
final readonly class ProjectListRepository
{
    public function __construct(private PortfolioService $portfolio, private ProjectStatusService $statuses) {}

    public function list(ProjectSort $sort, string $search = ''): ProjectListView
    {
        $visible = $this->portfolio->visibleProjects()->matching($search);

        return ProjectListView::sorted(
            array_map(fn(ProjectSummary $p): ProjectListRow => new ProjectListRow($p, $this->statuses->forProject($p->id)), $visible->projects),
            $sort,
            $visible->soldDays,
            $visible->contractAmount,
        );
    }
}
