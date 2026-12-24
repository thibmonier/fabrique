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
}
