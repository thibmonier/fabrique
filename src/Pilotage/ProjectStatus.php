<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The health of a project and what explains it. A status without its reasons teaches the project
 * manager nothing, so the six criteria travel with it, evaluated or not.
 */
final readonly class ProjectStatus
{
    /** @param list<CriterionResult> $criteria all six, in the order of CriterionKey */
    public function __construct(public string $projectId, public Status $status, public array $criteria) {}

    /** The result of one criterion. The calculator always returns the six, in the order of CriterionKey. */
    public function result(CriterionKey $key): CriterionResult
    {
        foreach ($this->criteria as $result) {
            if ($result->key === $key) {
                return $result;
            }
        }

        throw new \LogicException('Le statut porte toujours les six critères.');
    }

    /** The criterion that sets the status: the worst one that counts for the health, the first on a tie. Null when none does. */
    public function trigger(): ?CriterionResult
    {
        return $this->reasons()[0] ?? null;
    }

    /**
     * Every criterion that is orange or red and counts for the health, the most severe first.
     *
     * @return list<CriterionResult>
     */
    public function reasons(): array
    {
        $triggered = array_values(array_filter($this->criteria, static fn(CriterionResult $r): bool => $r->triggered() && $r->key->affectsHealth()));
        usort($triggered, static fn(CriterionResult $a, CriterionResult $b): int => self::severityOf($b) <=> self::severityOf($a));

        return $triggered;
    }

    /**
     * The orange or red criteria that leave the health alone: reminders, not alerts.
     *
     * @return list<CriterionResult>
     */
    public function reminders(): array
    {
        return array_values(array_filter($this->criteria, static fn(CriterionResult $r): bool => $r->triggered() && !$r->key->affectsHealth()));
    }

    /**
     * The criteria that could not be evaluated: reported, and never counted as green.
     *
     * @return list<CriterionResult>
     */
    public function notEvaluable(): array
    {
        return array_values(array_filter($this->criteria, static fn(CriterionResult $r): bool => null === $r->status));
    }

    private static function severityOf(CriterionResult $result): int
    {
        return $result->status?->severity() ?? 0;
    }
}
