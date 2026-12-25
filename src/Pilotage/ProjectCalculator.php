<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The only place where the project formulas of docs/02 live: screens, API and exports call it.
 * Pure PHP, no database, no framework (CT-03).
 *
 * Every formula that divides by something that can be absent (sold days, contract amount, landing,
 * average cost) receives that something as an Indicator, so the absence travels as "not computable"
 * and the division is never reached.
 *
 * Assumption, to confirm before leaving the fictional dataset (docs/02): the remaining work, the
 * sold days and the lost margin are valued at the project's average daily cost, weighted by the
 * days consumed.
 */
final class ProjectCalculator
{
    public function calculate(ProjectFacts $facts): ProjectIndicators
    {
        $in = Inputs::from($facts);
        $progress = $this->progress($in);

        return new ProjectIndicators(
            $facts->projectId,
            $in->consumed,
            $facts->remainingDays,
            $in->landing,
            $this->drift($in),
            $progress,
            $this->combine(static fn(Ratio $contract, Ratio $progress): Ratio => $contract->mul($progress), $in->contract, $progress),
            $this->soldMargin($in),
            $this->completionMargin($in),
            $this->lostMargin($in),
            $facts->invoicedCents,
            $in->sold,
        );
    }

    private function progress(Inputs $in): Indicator
    {
        return $this->combine(static fn(Ratio $landing): Ratio => $landing->isZero() ? Ratio::fromInt(0) : $in->consumed->div($landing), $in->landing);
    }

    private function drift(Inputs $in): Indicator
    {
        return $this->combine(static fn(Ratio $landing, Ratio $sold): Ratio => $landing->div($sold)->sub(Ratio::fromInt(1)), $in->landing, $in->sold);
    }

    private function soldMargin(Inputs $in): Indicator
    {
        return $this->combine(static fn(Ratio $contract, Ratio $sold, Ratio $cost): Ratio => $contract->sub($sold->mul($cost))->div($contract), $in->contract, $in->sold, $in->cost);
    }

    private function completionMargin(Inputs $in): Indicator
    {
        return $this->combine(
            static fn(Ratio $contract, Ratio $remaining, Ratio $cost): Ratio => $contract->sub($in->consumedCost)->sub($remaining->mul($cost))->div($contract),
            $in->contract,
            $in->remaining,
            $in->cost,
        );
    }

    private function lostMargin(Inputs $in): Indicator
    {
        return $this->combine(static fn(Ratio $landing, Ratio $sold, Ratio $cost): Ratio => $landing->sub($sold)->mul($cost), $in->landing, $in->sold, $in->cost);
    }

    /**
     * Applies the formula only when every input is computable; otherwise the first missing reason wins.
     *
     * @param \Closure(Ratio): Ratio|\Closure(Ratio, Ratio): Ratio|\Closure(Ratio, Ratio, Ratio): Ratio $formula
     */
    private function combine(\Closure $formula, Indicator ...$inputs): Indicator
    {
        $values = [];
        foreach ($inputs as $input) {
            if (!$input instanceof Computed) {
                return $input;
            }
            $values[] = $input->value;
        }

        return new Computed($formula(...$values));
    }
}
