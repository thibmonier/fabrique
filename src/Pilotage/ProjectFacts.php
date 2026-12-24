<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * Everything the calculation needs about one project, as plain values. Built by the caller from
 * its own storage: Pilotage never sees another module's entities (docs/05, "Modules").
 * Selecting the rows is the caller's job (weeks started before the reference date, latest
 * remaining-work entry over all lots); combining them is Pilotage's.
 */
final readonly class ProjectFacts
{
    /**
     * @param ?Ratio $soldDays      null when unknown (nullable column since the CSV import)
     * @param int $contractCents    contract amount, in cents
     * @param list<ConsumedLine> $consumed
     * @param ?Ratio $remainingDays null when no remaining work was ever entered; zero is an entry
     * @param int $invoicedCents    sum of the instalments invoiced or collected
     */
    public function __construct(
        public string $projectId,
        public ?Ratio $soldDays,
        public int $contractCents,
        public array $consumed,
        public ?Ratio $remainingDays,
        public int $invoicedCents,
    ) {}
}
