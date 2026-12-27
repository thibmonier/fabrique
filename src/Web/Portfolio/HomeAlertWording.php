<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Computed;
use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\Indicator;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;

/**
 * The French sentences of an alert: what was found, the threshold crossed and how long ago. It
 * chooses words and formats; the value, the threshold and the status all come from Pilotage.
 */
final readonly class HomeAlertWording
{
    private const LIMIT_SUFFIX = [
        'echeance_non_facturee' => ' de retard',
        'reste_a_faire_non_actualise' => ' sans mise à jour',
    ];

    public function __construct(private StatusPresenter $statuses = new StatusPresenter()) {}

    public function finding(CriterionResult $result, ProjectHealth $health, ?BillingLine $late): string
    {
        $indicators = $health->indicators;
        $value = $result->value ?? throw new \LogicException('Un critère franchi porte sa valeur.');

        return match ($result->key) {
            CriterionKey::Drift => sprintf(
                'Atterrissage à %s jours pour %s vendus, soit %s.',
                $this->days($indicators->landing),
                $this->days($indicators->sold),
                NumberFormat::signedPercent($value),
            ),
            CriterionKey::MarginGap => sprintf(
                'Marge à terminaison à %s, contre %s vendue.',
                $this->margin($indicators->completionMargin),
                $this->margin($indicators->soldMargin),
            ),
            CriterionKey::UnbilledMilestone => sprintf(
                '%s à facturer depuis %s jours.',
                null === $late ? 'Échéance' : 'Échéance de ' . NumberFormat::euros(Ratio::fromInt($late->cents)),
                NumberFormat::days($value),
            ),
            CriterionKey::StaleRemainingWork => sprintf('Reste à faire non mis à jour depuis %s semaines.', NumberFormat::days($value)),
            CriterionKey::OverConsumption, CriterionKey::MissingWeeklyReport => $this->statuses->reason($result)->text,
        };
    }

    /** "Seuil critique : 10 % · dépassé cette semaine": the threshold and the age of the alert. */
    public function threshold(?CriterionResult $result, Status $status, \DateTimeImmutable $since, \DateTimeImmutable $today): string
    {
        $word = Status::Red === $status ? 'Seuil critique' : 'Seuil';
        $limit = null === $result?->limit ? 'sans objet, une donnée manque' : $this->limit($result);

        return $word . ' : ' . $limit . ' · ' . $this->age($since, $today);
    }

    private function limit(CriterionResult $result): string
    {
        $limit = NumberFormat::days($result->limit ?? throw new \LogicException('Un critère franchi porte son seuil.'));
        if (CriterionKey::Drift === $result->key) {
            return $limit . ' %';
        }
        if (CriterionKey::OverConsumption === $result->key) {
            return $limit . ' jours vendus';
        }

        return $limit . ' ' . $result->key->unit() . (self::LIMIT_SUFFIX[$result->key->value] ?? '');
    }

    private function age(\DateTimeImmutable $since, \DateTimeImmutable $today): string
    {
        return $since->format('o-W') >= $today->format('o-W') ? 'dépassé cette semaine' : 'depuis le ' . $since->format('d/m/Y');
    }

    private function days(Indicator $days): string
    {
        return $days instanceof Computed ? NumberFormat::days($days->value) : '—';
    }

    private function margin(Indicator $margin): string
    {
        return $margin instanceof Computed ? NumberFormat::percent($margin->value->percent()) : 'non calculable';
    }

    /** The sentence of a status whose cause is a missing datum: the criterion that could not be evaluated, with what to do. */
    public function unreadable(ProjectHealth $health): string
    {
        $first = $health->status->notEvaluable()[0] ?? null;

        return null === $first ? 'Le statut ne s’explique par aucune règle lisible.' : $this->statuses->reason($first)->text;
    }

    public function isRemainingWorkMissing(ProjectHealth $health): bool
    {
        foreach ($health->status->notEvaluable() as $result) {
            if (Reason::RemainingMissing === $result->reason) {
                return true;
            }
        }

        return false;
    }
}
