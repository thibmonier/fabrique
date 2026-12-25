<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\ProjectIndicators;
use App\Pilotage\ProjectStatus;

/** The figures of a project, its status and since when it has that status: what screen and API both present. */
final readonly class ProjectHealth
{
    public function __construct(public ProjectIndicators $indicators, public ProjectStatus $status, public \DateTimeImmutable $since) {}
}
