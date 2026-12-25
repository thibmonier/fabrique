<?php

declare(strict_types=1);

namespace App\Web\Api;

use App\Pilotage\CriterionResult;
use App\Pilotage\Ratio;
use App\Web\Portfolio\ProjectHealth;
use App\Web\Portfolio\StatusPresenter;

/**
 * Presents the calculated status for JSON, with the same words as the project sheet (they share
 * StatusPresenter) and the same figures (they share ProjectStatusService): screen and API cannot
 * tell a project manager two different stories (FR-020).
 */
final readonly class StatusPayload
{
    public function __construct(private StatusPresenter $presenter = new StatusPresenter()) {}

    /** @return array<string, mixed> */
    public function from(ProjectHealth $health): array
    {
        $sheet = $this->presenter->present($health);
        $status = $health->status;

        return [
            'statut' => $status->status->value,
            'libelle' => $sheet->word,
            'depuis' => $health->since->format('Y-m-d'),
            'critere_declencheur' => $status->trigger()?->key->value,
            'motifs' => array_map($this->reason(...), $status->reasons()),
            'relances' => array_map($this->reason(...), $status->reminders()),
            'non_evaluables' => array_map($this->reason(...), $status->notEvaluable()),
        ];
    }

    /** @return array<string, mixed> */
    private function reason(CriterionResult $result): array
    {
        return [
            'critere' => $result->key->value,
            'libelle' => $result->key->label(),
            'statut' => $result->status?->value,
            'valeur' => null === $result->value ? null : self::number($result->value),
            'seuil' => null === $result->limit ? null : self::number($result->limit),
            'unite' => $result->key->unit(),
            'texte' => $this->presenter->reason($result)->text,
        ];
    }

    private static function number(Ratio $ratio): float
    {
        return (float) $ratio->toDecimal(2);
    }
}
