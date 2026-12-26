<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\Ratio;

/**
 * French wording of a billing schedule (docs/04). It formats and chooses words; the figures, the
 * balance and the alert come from Pilotage.
 */
final class BillingSchedulePresenter
{
    private const NOT_COMPUTABLE = 'non calculable';

    public function __construct(private StatusPresenter $statuses = new StatusPresenter()) {}

    public function present(BillingScheduleView $view): BillingSheet
    {
        $remaining = $this->positive($view->balance->remaining);
        $advance = $this->positive($view->balance->advance);

        return new BillingSheet(
            $view->projectId,
            $view->projectName,
            $view->client,
            array_map(fn(BillingLine $line): BillingSheetLine => $this->line($line, $view), $view->lines),
            NumberFormat::euros(Ratio::fromInt($view->invoicedCents)),
            $view->producedRevenue instanceof Computed ? NumberFormat::euros($view->producedRevenue->value) : self::NOT_COMPUTABLE,
            $this->remaining($view, $advance),
            null === $advance ? null : NumberFormat::euros($advance),
            $view->producedRevenue->reason()?->request(),
            null === $view->alert ? null : $this->statuses->reason($view->alert),
        );
    }

    private function line(BillingLine $line, BillingScheduleView $view): BillingSheetLine
    {
        $alert = $view->alert;
        $triggers = null !== $line->daysLate && null !== $alert && $alert->value?->equals(Ratio::fromInt($line->daysLate));

        return new BillingSheetLine(
            $line->label,
            $line->dueOn,
            NumberFormat::euros(Ratio::fromInt($line->cents)),
            $line->state,
            null === $line->daysLate ? null : $line->daysLate . (1 === $line->daysLate ? ' jour de retard' : ' jours de retard'),
            $triggers ? $alert->status : null,
        );
    }

    /** What is left to invoice: written as soon as it is calculable, "0 €" included, except when it is an advance. */
    private function remaining(BillingScheduleView $view, ?Ratio $advance): ?string
    {
        if (null !== $advance) {
            return null;
        }

        return $view->balance->remaining instanceof Computed ? NumberFormat::euros($view->balance->remaining->value) : self::NOT_COMPUTABLE;
    }

    /** The amount of an indicator when it is calculated and above zero. */
    private function positive(Indicator $amount): ?Ratio
    {
        return $amount instanceof Computed && $amount->value->isPositive() ? $amount->value : null;
    }
}
