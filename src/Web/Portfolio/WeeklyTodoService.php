<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * "À faire cette semaine": what the manager owes this week, for the projects they may see.
 *
 * Only the weekly reports to fill in are listed. The missing time and the overdue actions of the
 * mockup are illustrative: docs/03 says no file lets them be recalculated and forbids developing
 * them in the prototype, so nothing is invented here (see the report of US-023).
 */
final readonly class WeeklyTodoService
{
    public function __construct(private ProjectListRepository $projects, private UrlGeneratorInterface $urls) {}

    /** @return list<WeeklyTodoItem> in the order of the project list; none carries a date, so none is more urgent than another */
    public function current(): array
    {
        $items = [];
        // shortcut: the three services of the home screen each ask ProjectListRepository for the whole
        // list, so one page computes it three times. Fine at 12 projects; share one read when the
        // portfolio outgrows that, or when the home screen shows a fourth region (US-023).
        foreach ($this->projects->list(ProjectSort::Drift)->rows as $row) {
            $late = $this->missingReport($row->health->status->reminders());
            if (null !== $late) {
                $items[] = $this->item($row, $late);
            }
        }
        usort($items, static fn(WeeklyTodoItem $a, WeeklyTodoItem $b): int => $a->projectId <=> $b->projectId);

        return $items;
    }

    /** @param list<CriterionResult> $reminders */
    private function missingReport(array $reminders): ?CriterionResult
    {
        foreach ($reminders as $reminder) {
            if (CriterionKey::MissingWeeklyReport === $reminder->key) {
                return $reminder;
            }
        }

        return null;
    }

    private function item(ProjectListRow $row, CriterionResult $late): WeeklyTodoItem
    {
        $weeks = NumberFormat::days($late->value ?? throw new \LogicException('Un critère franchi porte sa valeur.'));

        return new WeeklyTodoItem(
            $row->project->id,
            $row->project->nom,
            'Remplir le point hebdomadaire',
            sprintf('%s · %s sans point', $row->project->nom, '1' === $weeks ? '1 semaine' : $weeks . ' semaines'),
            null,
            'Commencer',
            $this->urls->generate('app_project', ['id' => $row->project->id]),
        );
    }
}
