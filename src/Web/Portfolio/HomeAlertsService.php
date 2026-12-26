<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\Status;
use App\Shared\ReferenceDate;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The alerts of the home page, one per project that is not green, ranked by gravity then by age,
 * oldest first, then by identifier so the order is stable (ACC-03). The projects come from
 * ProjectListRepository, which applies the actor's rights before anything else, and each status
 * from Pilotage: the rule, the value and the threshold are called, never recalculated (NFR-010).
 */
final readonly class HomeAlertsService
{
    /** ACC-03: five alerts at most on screen, then a link to the list. */
    public const LIMIT = 5;

    public function __construct(
        private ProjectListRepository $projects,
        private BillingScheduleRepository $billing,
        private ReferenceDate $referenceDate,
        private UrlGeneratorInterface $urls,
        private HomeAlertWording $wording = new HomeAlertWording(),
        private StatusPresenter $statuses = new StatusPresenter(),
    ) {}

    public function current(): HomeAlerts
    {
        // shortcut: the three services of the home screen each ask ProjectListRepository for the whole
        // list, so one page computes it three times. Fine at 12 projects; share one read when the
        // portfolio outgrows that, or when the home screen shows a fourth region (US-023).
        $rows = $this->projects->list(ProjectSort::Drift)->rows;
        $alerts = array_values(array_filter(array_map($this->alertOf(...), $rows)));
        usort($alerts, static fn(HomeAlert $a, HomeAlert $b): int => $b->status->severity() <=> $a->status->severity() ?: $a->since <=> $b->since ?: $a->projectId <=> $b->projectId);

        return new HomeAlerts(array_slice($alerts, 0, self::LIMIT), max(0, count($alerts) - self::LIMIT), count($rows), $this->referenceDate->value);
    }

    private function alertOf(ProjectListRow $row): ?HomeAlert
    {
        $health = $row->health;
        if (Status::Green === $health->status->status) {
            return null;
        }
        $trigger = $health->status->trigger();
        $key = $trigger?->key;
        [$label, $path] = $this->action($row->project->id, $key, $this->wording->isRemainingWorkMissing($health));

        return new HomeAlert(
            $row->project->id,
            $row->project->nom,
            $health->status->status,
            $this->statuses->present($health)->word,
            $key,
            $key?->label() ?? 'Règle non lisible',
            null === $trigger ? $this->wording->unreadable($health) : $this->wording->finding($trigger, $health, $this->lateInstalment($trigger, $row->project->id)),
            $trigger?->value,
            $trigger?->limit,
            $this->wording->threshold($trigger, $health->status->status, $health->since, $this->referenceDate->value),
            $health->since,
            $label,
            $path,
        );
    }

    /**
     * The screen that lets the manager act on the rule: the remaining-work entry for what depends
     * on it, the billing schedule for a late instalment, the project sheet for the rest.
     *
     * @return array{string, string} label and path
     */
    private function action(string $projectId, ?CriterionKey $key, bool $remainingMissing): array
    {
        return match (true) {
            CriterionKey::UnbilledMilestone === $key => ['Voir l’échéancier', $this->urls->generate('app_billing_project', ['id' => $projectId])],
            $remainingMissing,
            CriterionKey::Drift === $key,
            CriterionKey::StaleRemainingWork === $key,
            CriterionKey::OverConsumption === $key => ['Revoir le reste à faire', $this->urls->generate('app_project', ['id' => $projectId]) . '#reste-saisie'],
            default => ['Voir le projet', $this->urls->generate('app_project', ['id' => $projectId])],
        };
    }

    /** The instalment the "late invoice" alert is about: the one waiting the longest. */
    private function lateInstalment(CriterionResult $trigger, string $projectId): ?BillingLine
    {
        if (CriterionKey::UnbilledMilestone !== $trigger->key) {
            return null;
        }
        $late = array_filter($this->billing->forProject($projectId)->lines, static fn(BillingLine $l): bool => null !== $l->daysLate);
        usort($late, static fn(BillingLine $a, BillingLine $b): int => $b->daysLate <=> $a->daysLate);

        return $late[0] ?? null;
    }
}
