<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\ProjectStatusCalculator;
use App\Shared\ReferenceDate;
use App\Suivi\Status\StatusHistoryReader;
use App\Suivi\Status\StatusHistoryWriter;

/**
 * The single entry point to the status of a project: the screens and GET /api/projets/{id} both
 * call it, so they cannot diverge (FR-020, NFR-010). The right to see the project is checked by
 * ProjectIndicatorsService, which this service goes through; it holds no rule of its own.
 *
 * Each calculation is recorded in the history when the status differs from the last one recorded
 * (TASK-045). The status is recalculated at every read, as the figures are (ADR-03), so the day
 * recorded is the one of the first read after the change.
 */
final readonly class ProjectStatusService
{
    public function __construct(
        private ProjectIndicatorsService $indicators,
        private ProjectFactsRepository $facts,
        private ProjectStatusCalculator $calculator,
        private StatusSnapshotFactory $snapshots,
        private StatusHistoryWriter $writer,
        private StatusHistoryReader $history,
        private ReferenceDate $referenceDate,
    ) {}

    public function forProject(string $projectId): ProjectHealth
    {
        $indicators = $this->indicators->forProject($projectId);
        $status = $this->calculator->calculate($indicators, $this->facts->statusFacts($projectId, $this->referenceDate->value));
        $this->writer->record($this->snapshots->from($status), $this->referenceDate->value);

        return new ProjectHealth($indicators, $status, $this->history->latest($projectId)->on ?? $this->referenceDate->value);
    }
}
