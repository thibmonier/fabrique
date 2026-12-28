<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * Invoiced over contract amount (docs/02, "Écart de marge et part facturée"). A fraction,
 * unrounded and uncapped; nothing invoiced is a share of zero, not a missing datum.
 */
final class BilledShare
{
    /** @param Indicator $contract the contract amount, in cents */
    public static function of(int $invoicedCents, Indicator $contract): Indicator
    {
        if (!$contract instanceof Computed) {
            return $contract;
        }
        if (!$contract->value->isPositive()) {
            return new NotComputable(Reason::ContractAmountMissing);
        }

        return new Computed(Ratio::fromInt($invoicedCents)->div($contract->value));
    }
}
