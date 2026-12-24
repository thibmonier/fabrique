<?php

declare(strict_types=1);

namespace App\Acces\Masking;

use App\Acces\Domain\AccessPolicy;
use App\Acces\Domain\Action;
use App\Acces\Domain\Actor;

/**
 * NFR-006: a total that would let someone deduce one person's cost is masked.
 *
 * Hiding the daily-cost field is not enough, because a cost total over a known number of days
 * gives the rate back: total ÷ days. Two situations make it deducible, and both are judged on
 * the contributions that remain AFTER the visibility filters (a filter can shrink a harmless
 * total down to one person):
 *  - fewer than two people contribute: the total is that person's cost;
 *  - a single profile contributes: total ÷ days is the daily cost of that profile, which is the
 *    figure only the director may see.
 *
 * Whoever may see daily costs (the director) sees the total as it is.
 *
 * shortcut: this blocks the direct deduction. Subtracting two unmasked totals (all, minus all but
 * one) is not detected; closing it needs a query budget or minimum group sizes per filter
 * combination. Revisit before exposing the API beyond the prototype.
 */
final readonly class CostTotalMasker
{
    public function __construct(private AccessPolicy $policy) {}

    /** @param list<CostContribution> $contributions already filtered for this actor */
    public function mask(Actor $actor, array $contributions): MaskedTotal
    {
        if ($this->policy->decide($actor, Action::DailyCostView)->isAllowed()) {
            return MaskedTotal::visible($this->sum($contributions));
        }
        $reason = $this->reasonToMask($contributions);

        return null === $reason ? MaskedTotal::visible($this->sum($contributions)) : MaskedTotal::masked($reason);
    }

    /** @param list<CostContribution> $contributions */
    private function reasonToMask(array $contributions): ?string
    {
        $people = array_unique(array_map(static fn(CostContribution $c): string => $c->collaboratorId, $contributions));
        $profiles = array_unique(array_map(static fn(CostContribution $c): string => $c->profile, $contributions));
        if (1 === count($people)) {
            return 'Total masqué : il ne porte que sur une seule personne, dont il révélerait le coût.';
        }
        if (1 === count($profiles)) {
            return 'Total masqué : il ne porte que sur un seul profil, dont il révélerait le coût journalier.';
        }

        return null;
    }

    /** @param list<CostContribution> $contributions */
    private function sum(array $contributions): int
    {
        return array_sum(array_map(static fn(CostContribution $c): int => $c->costCents, $contributions));
    }
}
