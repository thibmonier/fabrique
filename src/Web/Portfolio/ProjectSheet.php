<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Projet\Repository\ProjectSummary;

/** Everything the project sheet displays, already calculated and formatted: the template does no arithmetic. */
final readonly class ProjectSheet
{
    /**
     * @param list<SheetFigure> $figures
     * @param list<SheetFigure> $margins the two margins, whose calculation opens from the figure (US-006)
     * @param list<SheetNotice> $notices
     */
    public function __construct(
        public ProjectSummary $project,
        public array $figures,
        public array $margins,
        public array $notices,
        public SheetHealth $health,
        public ?\DateTimeImmutable $lastImportAt,
        public string $referenceDate,
    ) {}
}
