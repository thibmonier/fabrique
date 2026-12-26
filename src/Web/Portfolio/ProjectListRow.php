<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Projet\Repository\ProjectSummary;

/** One project of the list: what is stored about it and what is calculated from it. */
final readonly class ProjectListRow
{
    public function __construct(public ProjectSummary $project, public ProjectHealth $health) {}
}
