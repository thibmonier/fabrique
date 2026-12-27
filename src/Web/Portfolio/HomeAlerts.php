<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** The alerts of the home page: the five most serious, and how many the cap leaves out (ACC-03). */
final readonly class HomeAlerts
{
    /**
     * @param list<HomeAlert> $shown          ranked, at most HomeAlertsService::LIMIT
     * @param int $hidden                     alerts beyond the cap, reachable from the list of projects
     * @param int $projectCount               every project the actor may see, alerting or not
     */
    public function __construct(public array $shown, public int $hidden, public int $projectCount, public \DateTimeImmutable $on) {}

    public function total(): int
    {
        return count($this->shown) + $this->hidden;
    }

    /** The title of the page states the fact, with its figure (docs/04, "Titres : constat ou description"). */
    public function headline(): string
    {
        return match (true) {
            0 === $this->projectCount => 'Aucun projet à suivre',
            0 === $this->total() => sprintf('Aucune alerte sur vos %d projets', $this->projectCount),
            default => sprintf('%d alerte%s sur vos %d projets', $this->total(), $this->total() > 1 ? 's' : '', $this->projectCount),
        };
    }
}
