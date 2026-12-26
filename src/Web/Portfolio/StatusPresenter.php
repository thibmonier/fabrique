<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\Status;

/**
 * French wording of the status and of its reasons (docs/04, "Statuts"). It formats and chooses
 * words; the status and every figure come from Pilotage.
 */
final class StatusPresenter
{
    private const WORDS = ['vert' => 'Sous contrôle', 'orange' => 'À surveiller', 'rouge' => 'Critique'];

    public function present(ProjectHealth $health): SheetHealth
    {
        $status = $health->status;

        return new SheetHealth(
            $status->status,
            self::WORDS[$status->status->value],
            $health->since->format('d/m/Y'),
            array_map($this->reason(...), $status->reasons()),
            array_map($this->reason(...), $status->reminders()),
            array_map($this->reason(...), $status->notEvaluable()),
        );
    }

    public function reason(CriterionResult $result): SheetReason
    {
        $label = $result->key->label();

        return new SheetReason($result->key->value, $label, $label . ' : ' . $this->sentence($result), $result->status);
    }

    private function sentence(CriterionResult $result): string
    {
        if (null === $result->status || null === $result->value) {
            $reason = $result->reason;

            return 'non évaluable. ' . ($reason?->request() ?? $reason?->message() ?? '');
        }
        if (CriterionKey::OverConsumption === $result->key) {
            return NumberFormat::days($result->value) . ' jours consommés pour ' . NumberFormat::days($result->limit ?? $result->value) . ' vendus.';
        }

        return $this->value($result) . ' pour un seuil ' . (Status::Red === $result->status ? 'critique' : 'à surveiller') . ' de ' . $this->limit($result) . '.';
    }

    private function value(CriterionResult $result): string
    {
        $value = $result->value ?? throw new \LogicException('Un critère évalué porte sa valeur.');

        return CriterionKey::Drift === $result->key ? NumberFormat::signedPercent($value) : NumberFormat::days($value) . ' ' . $result->key->unit();
    }

    private function limit(CriterionResult $result): string
    {
        $limit = $result->limit ?? throw new \LogicException('Un critère franchi porte son seuil.');

        return NumberFormat::days($limit) . ' ' . $result->key->unit();
    }
}
