<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * What is left to invoice on the produced revenue, or what was invoiced beyond it (docs/02:
 * "Reste à facturer sur le produit" and "Facturé d'avance"). At most one of the two is above zero.
 * An amount in cents; never a zero when the produced revenue itself cannot be calculated.
 */
final readonly class BillingBalance
{
    private function __construct(public Indicator $remaining, public Indicator $advance) {}

    public static function of(Indicator $producedRevenue, int $invoicedCents): self
    {
        if ($producedRevenue instanceof NotComputable) {
            return new self($producedRevenue, $producedRevenue);
        }
        $gap = $producedRevenue instanceof Computed ? $producedRevenue->value->sub(Ratio::fromInt($invoicedCents)) : throw new \LogicException('Un chiffre est calculé ou non calculable.');
        $zero = Ratio::fromInt(0);

        return new self(new Computed($gap->isPositive() ? $gap : $zero), new Computed($gap->isPositive() || $gap->isZero() ? $zero : $zero->sub($gap)));
    }
}
