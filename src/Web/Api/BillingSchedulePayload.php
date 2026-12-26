<?php

declare(strict_types=1);

namespace App\Web\Api;

use App\Pilotage\Ratio;
use App\Web\Portfolio\BillingLine;
use App\Web\Portfolio\BillingScheduleView;

/**
 * Presents a billing schedule for JSON. The alert is the status reason of the criterion, worded by
 * the same presenter as the project sheet: screen and API cannot tell two stories (US-012).
 */
final readonly class BillingSchedulePayload
{
    public function __construct(private StatusPayload $status) {}

    public function from(BillingScheduleView $view): BillingScheduleResource
    {
        return new BillingScheduleResource(
            $view->projectId,
            array_map($this->line(...), $view->lines),
            self::euros($view->invoicedCents),
            IndicatorsPayload::eurosFigure($view->producedRevenue),
            IndicatorsPayload::eurosFigure($view->balance->remaining),
            IndicatorsPayload::eurosFigure($view->balance->advance),
            null === $view->alert ? null : $this->status->reason($view->alert),
        );
    }

    /** @return array<string, mixed> */
    private function line(BillingLine $line): array
    {
        return [
            'libelle' => $line->label,
            'date_prevue' => $line->dueOn->format('Y-m-d'),
            'montant' => self::euros($line->cents),
            'etat' => $line->state->value,
            'jours_de_retard' => $line->daysLate,
        ];
    }

    private static function euros(int $cents): float
    {
        return (float) Ratio::fromInt($cents)->div(Ratio::fromInt(100))->toDecimal(2);
    }
}
