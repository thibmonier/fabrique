<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectStatus;
use App\Suivi\Status\StatusSnapshot;

/**
 * Translates what Pilotage decided into the plain values Suivi stores: Suivi may not know Pilotage
 * (docs/05, "Modules"). The decimals are display values; the history keeps what the screen showed.
 */
final class StatusSnapshotFactory
{
    public function from(ProjectStatus $status): StatusSnapshot
    {
        $results = [...$status->reasons(), ...$status->reminders(), ...$status->notEvaluable()];

        return new StatusSnapshot($status->projectId, $status->status->value, $status->trigger()?->key->value, array_map($this->reason(...), $results));
    }

    /** @return array<string, ?string> */
    private function reason(CriterionResult $result): array
    {
        return [
            'critere' => $result->key->value,
            'statut' => $result->status?->value,
            'valeur' => $result->value?->toDecimal(2),
            'seuil' => $result->limit?->toDecimal(2),
            'unite' => $result->key->unit(),
            'motif' => $result->reason?->message(),
        ];
    }
}
