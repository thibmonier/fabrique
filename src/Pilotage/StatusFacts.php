<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The dates the status criteria read, as plain values built by the caller from its own storage
 * (docs/05, "Modules"). "Today" is an argument and never read from a clock here: a calculation
 * that depends on the real date cannot be tested (rule 07).
 */
final readonly class StatusFacts
{
    /**
     * @param list<\DateTimeImmutable> $unbilledDueDates due dates of the milestones not invoiced yet
     * @param ?\DateTimeImmutable $remainingEnteredOn    date of the latest remaining-work entry; null when none
     * @param ?\DateTimeImmutable $lastReportWeek        Monday of the latest published weekly report; null when none
     * @param ?\DateTimeImmutable $firstTimeWeek         Monday of the first week with time entered; null when none
     */
    public function __construct(
        public \DateTimeImmutable $today,
        public array $unbilledDueDates,
        public ?\DateTimeImmutable $remainingEnteredOn,
        public ?\DateTimeImmutable $lastReportWeek,
        public ?\DateTimeImmutable $firstTimeWeek,
    ) {}

    /** Whole days from a date to today; negative when the date is still to come. */
    public function daysSince(\DateTimeImmutable $date): int
    {
        $difference = $date->setTime(0, 0)->diff($this->today->setTime(0, 0));

        return (int) $difference->days * ($difference->invert ? -1 : 1);
    }
}
