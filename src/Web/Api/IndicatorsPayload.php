<?php

declare(strict_types=1);

namespace App\Web\Api;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;

/**
 * Presents ProjectIndicators for JSON: the only place where exact fractions become display numbers
 * (percentages and euros rounded to two decimals). A figure that cannot be calculated is
 * `calculable: false` with `valeur: null`, a reason and a request, never a zero.
 */
final class IndicatorsPayload
{
    /** @return array<string, mixed> */
    public static function from(ProjectIndicators $i): array
    {
        return [
            'consomme' => self::number($i->consumedDays),
            'reste_a_faire' => null === $i->remainingDays ? null : self::number($i->remainingDays),
            'atterrissage' => self::figure($i->landing, 'jours', static fn(Ratio $r): Ratio => $r),
            'derive' => self::figure($i->drift, 'pourcent', static fn(Ratio $r): Ratio => $r->percent()),
            'avancement' => self::figure($i->progress, 'pourcent', static fn(Ratio $r): Ratio => $r->percent()),
            'ca_produit' => self::figure($i->producedRevenue, 'euros', self::euros(...)),
            'marge_vendue' => self::figure($i->soldMargin, 'pourcent', static fn(Ratio $r): Ratio => $r->percent()),
            'marge_terminaison' => self::figure($i->completionMargin, 'pourcent', static fn(Ratio $r): Ratio => $r->percent()),
            'marge_perdue' => self::figure($i->lostMargin, 'euros', self::euros(...)),
            'facture' => self::number(self::euros(Ratio::fromInt($i->invoicedCents))),
            'statut_minimal' => $i->minimumStatus()->value,
            'demandes' => array_values(array_filter(array_map(static fn(Reason $reason): ?string => $reason->request(), $i->reasons()))),
        ];
    }

    /**
     * An amount in cents as a figure in euros: `calculable: false` and its reason when it cannot be calculated.
     *
     * @return array<string, mixed>
     */
    public static function eurosFigure(Indicator $amount): array
    {
        return self::figure($amount, 'euros', self::euros(...));
    }

    /**
     * @param \Closure(Ratio): Ratio $toUnit
     *
     * @return array<string, mixed>
     */
    private static function figure(Indicator $indicator, string $unit, \Closure $toUnit): array
    {
        if ($indicator instanceof Computed) {
            return ['calculable' => true, 'valeur' => self::number($toUnit($indicator->value)), 'unite' => $unit];
        }

        return ['calculable' => false, 'valeur' => null, 'unite' => $unit, 'motif' => $indicator->reason()?->message()];
    }

    private static function euros(Ratio $cents): Ratio
    {
        return $cents->div(Ratio::fromInt(100));
    }

    private static function number(Ratio $ratio): float
    {
        return (float) $ratio->toDecimal(2);
    }
}
