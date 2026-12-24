<?php

declare(strict_types=1);

namespace App\Pilotage;

/** Why an indicator is not computable, with the French wording shown on screen and in the API. */
enum Reason: string
{
    case SoldDaysMissing = 'jours_vendus_absents';
    case RemainingMissing = 'reste_a_faire_absent';
    case ContractAmountMissing = 'montant_contrat_absent';
    case CostBasisMissing = 'cout_moyen_indeterminable';
    case DailyRateMissing = 'cout_journalier_absent';

    public function message(): string
    {
        return match ($this) {
            self::SoldDaysMissing => 'Non calculable : les jours vendus sont absents ou nuls.',
            self::RemainingMissing => 'Non calculable : aucun reste à faire saisi.',
            self::ContractAmountMissing => 'Non calculable : le montant du contrat est absent ou nul.',
            self::CostBasisMissing => 'Non calculable : aucun temps saisi, le coût journalier moyen est indéterminé.',
            self::DailyRateMissing => 'Non calculable : un profil ayant du temps saisi n\'a pas de coût journalier.',
        };
    }

    /** The action asked from the project manager, or null when waiting is the only answer. */
    public function request(): ?string
    {
        return match ($this) {
            self::SoldDaysMissing => 'Corriger les jours vendus du projet.',
            self::RemainingMissing => 'Saisir le reste à faire du projet.',
            self::ContractAmountMissing => 'Corriger le montant du contrat du projet.',
            self::CostBasisMissing => null,
            self::DailyRateMissing => 'Corriger le coût journalier du profil concerné dans le référentiel.',
        };
    }

    /** A missing datum the manager must fix turns the project orange; a project not yet started does not. */
    public function requestsCorrection(): bool
    {
        return null !== $this->request();
    }
}
