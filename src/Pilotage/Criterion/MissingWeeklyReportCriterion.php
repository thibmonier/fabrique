<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\CriterionKey;
use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\StatusFacts;
use App\Pilotage\Threshold;

/**
 * Full weeks without a published report. It produces a reminder and never changes the health of
 * the project (docs/02, see CriterionKey::affectsHealth). A project that has not entered any time
 * yet does not expect its first report and is not penalised.
 */
final readonly class MissingWeeklyReportCriterion implements Criterion
{
    private const DAYS_PER_WEEK = 7;

    public function __construct(private Threshold $threshold) {}

    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult
    {
        $weeks = Ratio::fromInt($this->missingWeeks($facts));
        $status = $this->threshold->statusOf($weeks);

        return CriterionResult::evaluated(CriterionKey::MissingWeeklyReport, $status, $weeks, $this->threshold->limitOf($status));
    }

    /** The reports are due for every full week before the one the reference date falls in. */
    private function missingWeeks(StatusFacts $facts): int
    {
        $lastDue = $facts->today->modify('monday this week')->modify('-' . self::DAYS_PER_WEEK . ' days')->setTime(0, 0);
        if (null !== $facts->lastReportWeek) {
            return $this->weeksBetween($facts->lastReportWeek, $lastDue);
        }
        if (null === $facts->firstTimeWeek || $facts->firstTimeWeek > $lastDue) {
            return 0;
        }

        return $this->weeksBetween($facts->firstTimeWeek, $lastDue) + 1;
    }

    private function weeksBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        return max(0, intdiv((int) $from->setTime(0, 0)->diff($to)->format('%r%a'), self::DAYS_PER_WEEK));
    }
}
