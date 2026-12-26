<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Masking\MaskedTotal;
use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\Indicator;
use App\Pilotage\MarginTerms;
use App\Pilotage\Ratio;

/**
 * The two margin cards of the project sheet and the calculation behind each (US-006). Every amount
 * comes from Pilotage; this only words and formats them, and withholds the costs the viewer may not
 * see: the masker decides, once, for the whole calculation (NFR-006).
 */
final class MarginFigures
{
    /** @return list<SheetFigure> */
    public function build(ProjectHealth $health, MaskedTotal $consumedCost): array
    {
        $indicators = $health->indicators;
        $terms = $indicators->marginTerms;

        return [
            $this->sold($indicators->soldMargin, $terms, $consumedCost),
            $this->completion($health, $consumedCost),
        ];
    }

    private function sold(Indicator $margin, MarginTerms $terms, MaskedTotal $costs): SheetFigure
    {
        if (!$margin instanceof Computed) {
            return $this->unknown('marge_vendue', 'Marge vendue', $margin);
        }
        $calculation = new MarginCalculation(
            '(Montant du contrat − coût des jours vendus) ÷ montant du contrat',
            $this->terms($terms->contract, ['vendu' => ['Coût des jours vendus', $terms->soldCost]], $terms->soldAmount, $margin->value, $costs),
            $costs->reason,
        );

        return new SheetFigure('marge_vendue', 'Marge vendue', $this->percent($margin->value), 'Contrat moins le coût des jours vendus', null, null, null, $this->isLoss($margin->value), $calculation);
    }

    private function completion(ProjectHealth $health, MaskedTotal $costs): SheetFigure
    {
        $indicators = $health->indicators;
        $margin = $indicators->completionMargin;
        if (!$margin instanceof Computed) {
            return $this->unknown('marge_terminaison', 'Marge à terminaison', $margin);
        }
        $terms = $indicators->marginTerms;
        $calculation = new MarginCalculation(
            '(Montant du contrat − coût du consommé − coût du reste à faire) ÷ montant du contrat',
            $this->terms($terms->contract, ['consomme' => ['Coût du consommé', new Computed($terms->consumedCost)], 'reste' => ['Coût du reste à faire', $terms->remainingCost]], $terms->completionAmount, $margin->value, $costs),
            $costs->reason,
        );
        $gap = $health->status->result(CriterionKey::MarginGap);
        $sold = $indicators->soldMargin;

        return new SheetFigure(
            'marge_terminaison',
            'Marge à terminaison',
            $this->percent($margin->value),
            $sold instanceof Computed ? 'Vendue à ' . $this->percent($sold->value) : "Marge vendue non calculable : l'écart ne peut pas être mesuré.",
            null === $gap->value ? null : 'écart de ' . NumberFormat::pointsGap($gap->value),
            $gap->status,
            null,
            $this->isLoss($margin->value),
            $calculation,
        );
    }

    /**
     * @param array<string, array{string, Indicator}> $costTerms the cost terms, withheld together or not at all
     *
     * @return list<MarginTerm>
     */
    private function terms(Indicator $contract, array $costTerms, Indicator $amount, Ratio $margin, MaskedTotal $costs): array
    {
        $terms = [$this->term('contrat', 'Montant du contrat', $contract, false)];
        $result = NumberFormat::percent($margin->percent());
        if ($costs->isMasked()) {
            return [...$terms, new MarginTerm('resultat', 'Marge', $result)];
        }
        foreach ($costTerms as $key => [$label, $indicator]) {
            $terms[] = $this->term($key, $label, $indicator, true);
        }
        $terms[] = new MarginTerm('resultat', 'Marge', ($amount instanceof Computed ? NumberFormat::euros($amount->value) . ' · ' : '') . $result);

        return $terms;
    }

    private function term(string $key, string $label, Indicator $indicator, bool $deducted): MarginTerm
    {
        return new MarginTerm($key, $label, $indicator instanceof Computed ? NumberFormat::euros($indicator->value, $deducted) : 'non calculable');
    }

    private function unknown(string $key, string $label, Indicator $margin): SheetFigure
    {
        return new SheetFigure($key, $label, null, $margin->reason()?->message() ?? '');
    }

    private function percent(Ratio $fraction): string
    {
        return NumberFormat::percent($fraction->percent());
    }

    private function isLoss(Ratio $fraction): bool
    {
        return $fraction->compareTo(Ratio::fromInt(0)) < 0;
    }
}
