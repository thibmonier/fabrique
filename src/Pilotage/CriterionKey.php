<?php

declare(strict_types=1);

namespace App\Pilotage;

/** The six criteria of docs/02 "Statut d'un projet", in the order they are evaluated and displayed. */
enum CriterionKey: string
{
    case Drift = 'derive';
    case MarginGap = 'ecart_marge';
    case UnbilledMilestone = 'echeance_non_facturee';
    case StaleRemainingWork = 'reste_a_faire_non_actualise';
    case OverConsumption = 'consomme_superieur_vendu';
    case MissingWeeklyReport = 'point_hebdomadaire_manquant';

    private const LABELS = [
        'derive' => 'Dérive',
        'ecart_marge' => 'Écart entre marge vendue et marge à terminaison',
        'echeance_non_facturee' => 'Échéance non facturée',
        'reste_a_faire_non_actualise' => 'Reste à faire non actualisé',
        'consomme_superieur_vendu' => 'Consommé supérieur au vendu',
        'point_hebdomadaire_manquant' => 'Point hebdomadaire manquant',
    ];

    private const UNITS = [
        'derive' => '%',
        'ecart_marge' => 'points',
        'echeance_non_facturee' => 'jours',
        'reste_a_faire_non_actualise' => 'semaines',
        'consomme_superieur_vendu' => 'jours',
        'point_hebdomadaire_manquant' => 'semaines',
    ];

    public function label(): string
    {
        return self::LABELS[$this->value];
    }

    /** The unit of the value a result of this criterion carries. */
    public function unit(): string
    {
        return self::UNITS[$this->value];
    }

    /** A missing weekly report produces a reminder but leaves the health alone (docs/02). */
    public function affectsHealth(): bool
    {
        return self::MissingWeeklyReport !== $this;
    }
}
