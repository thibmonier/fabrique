<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Pilotage\Criterion\Criterion;
use App\Pilotage\Criterion\DriftCriterion;
use App\Pilotage\Criterion\MarginGapCriterion;
use App\Pilotage\Criterion\MissingWeeklyReportCriterion;
use App\Pilotage\Criterion\OverConsumptionCriterion;
use App\Pilotage\Criterion\StaleRemainingWorkCriterion;
use App\Pilotage\Criterion\UnbilledMilestoneCriterion;
use App\Pilotage\CriterionKey;
use App\Pilotage\Indicator;
use App\Pilotage\NotComputable;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\MarginTerms;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\ProjectStatusCalculator;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;
use App\Pilotage\StatusFacts;
use App\Pilotage\StatusThresholds;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-007 / FR-020: the six criteria of docs/02 "Statut d'un projet", one case per criterion and
 * per bound. Every expected value is read from data/resultats_attendus.json, section "statut":
 * no figure is written in this file.
 */
final class StatusCriteriaTest extends TestCase
{
    private const MONDAY = '2027-01-18';

    /** @return iterable<string, array{string, string, Status}> */
    private static function cases(string $criterion): iterable
    {
        foreach (ReferenceResults::cases($criterion) as $case) {
            yield $criterion . ' ' . $case['value'] . ($case['sold'] ? ' / ' . $case['sold'] : '') => [$case['value'], $case['sold'], $case['expected']];
        }
    }

    private static function thresholds(): StatusThresholds
    {
        return ReferenceResults::thresholds();
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function driftCases(): iterable
    {
        return self::cases('derive');
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function marginGapCases(): iterable
    {
        return self::cases('ecart_marge');
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function unbilledCases(): iterable
    {
        return self::cases('echeance_non_facturee');
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function staleCases(): iterable
    {
        return self::cases('reste_a_faire_non_actualise');
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function overConsumptionCases(): iterable
    {
        return self::cases('consomme_superieur_vendu');
    }

    /** @return iterable<string, array{string, string, Status}> */
    public static function weeklyReportCases(): iterable
    {
        return self::cases('point_hebdomadaire_manquant');
    }

    #[DataProvider('driftCases')]
    public function testUs007DriftBounds(string $percent, string $unused, Status $expected): void
    {
        $indicators = $this->indicators(drift: new Computed(Ratio::fromDecimal($percent)->div(Ratio::fromInt(100))));

        self::assertSame($expected, (new DriftCriterion(self::thresholds()->drift))->evaluate($indicators, $this->facts())->status);
    }

    #[DataProvider('marginGapCases')]
    public function testUs007MarginGapBoundsInPoints(string $points, string $unused, Status $expected): void
    {
        // The sold margin is fixed; the completion margin is lowered by the gap under test.
        $sold = Ratio::fromDecimal('0.35');
        $completion = $sold->sub(Ratio::fromDecimal($points)->div(Ratio::fromInt(100)));
        $indicators = $this->indicators(soldMargin: new Computed($sold), completionMargin: new Computed($completion));

        self::assertSame($expected, (new MarginGapCriterion(self::thresholds()->marginGap))->evaluate($indicators, $this->facts())->status);
    }

    #[DataProvider('unbilledCases')]
    public function testUs007UnbilledMilestoneBoundsInDaysLate(string $days, string $unused, Status $expected): void
    {
        $due = $this->today()->modify('-' . $days . ' days');
        $facts = $this->facts(unbilledDueDates: [$due]);

        self::assertSame($expected, (new UnbilledMilestoneCriterion(self::thresholds()->unbilledMilestone))->evaluate($this->indicators(), $facts)->status);
    }

    #[DataProvider('staleCases')]
    public function testUs007StaleRemainingWorkBoundsInDays(string $days, string $unused, Status $expected): void
    {
        $facts = $this->facts(remainingEnteredOn: $this->today()->modify('-' . $days . ' days'));

        self::assertSame($expected, (new StaleRemainingWorkCriterion(self::thresholds()->staleRemaining))->evaluate($this->indicators(), $facts)->status);
    }

    #[DataProvider('overConsumptionCases')]
    public function testUs007ConsumedAboveSoldIsRedWithoutAnOrangeStep(string $consumed, string $sold, Status $expected): void
    {
        $indicators = $this->indicators(consumed: Ratio::fromDecimal($consumed), sold: new Computed(Ratio::fromDecimal($sold)));

        self::assertSame($expected, (new OverConsumptionCriterion())->evaluate($indicators, $this->facts())->status);
    }

    #[DataProvider('weeklyReportCases')]
    public function testUs007MissingWeeklyReportBoundsInWeeks(string $weeks, string $unused, Status $expected): void
    {
        // The last full week before the reference date is the one a report is expected for.
        $lastExpected = $this->today()->modify('-7 days');
        $facts = $this->facts(lastReportWeek: $lastExpected->modify('-' . $weeks . ' weeks'), firstTimeWeek: $lastExpected->modify('-30 weeks'));

        self::assertSame($expected, (new MissingWeeklyReportCriterion(self::thresholds()->weeklyReport))->evaluate($this->indicators(), $facts)->status);
    }

    public function testUs007DriftWithoutSoldDaysIsNotEvaluableNeverGreenNorAnException(): void
    {
        $indicators = $this->indicators(drift: new NotComputable(Reason::SoldDaysMissing));

        $result = (new DriftCriterion(self::thresholds()->drift))->evaluate($indicators, $this->facts());

        self::assertNull($result->status);
        self::assertSame(Reason::SoldDaysMissing, $result->reason);
        self::assertFalse($result->triggered());
    }

    public function testUs007MarginGapNeedsBothMarginsAndReportsTheFirstMissingReason(): void
    {
        $indicators = $this->indicators(soldMargin: new Computed(Ratio::fromDecimal('0.3')), completionMargin: new NotComputable(Reason::DailyRateMissing));

        $result = (new MarginGapCriterion(self::thresholds()->marginGap))->evaluate($indicators, $this->facts());

        self::assertNull($result->status);
        self::assertSame(Reason::DailyRateMissing, $result->reason);
    }

    public function testUs007StaleRemainingWorkWithNoEntryIsNotEvaluable(): void
    {
        $result = (new StaleRemainingWorkCriterion(self::thresholds()->staleRemaining))->evaluate($this->indicators(), $this->facts(remainingEnteredOn: null));

        self::assertNull($result->status);
        self::assertSame(Reason::RemainingMissing, $result->reason);
    }

    public function testUs007OverConsumptionWithoutSoldDaysIsNotEvaluable(): void
    {
        $result = (new OverConsumptionCriterion())->evaluate($this->indicators(consumed: Ratio::fromInt(500), sold: new NotComputable(Reason::SoldDaysMissing)), $this->facts());

        self::assertNull($result->status);
        self::assertSame(Reason::SoldDaysMissing, $result->reason);
    }

    public function testUs007AProjectWithNoMilestoneToInvoiceTriggersNothing(): void
    {
        $result = (new UnbilledMilestoneCriterion(self::thresholds()->unbilledMilestone))->evaluate($this->indicators(), $this->facts(unbilledDueDates: []));

        self::assertSame(Status::Green, $result->status);
        self::assertFalse($result->triggered());
    }

    public function testUs007AMilestoneNotYetDueIsNotLate(): void
    {
        $result = (new UnbilledMilestoneCriterion(self::thresholds()->unbilledMilestone))->evaluate($this->indicators(), $this->facts(unbilledDueDates: [$this->today()->modify('+3 days')]));

        self::assertSame(Status::Green, $result->status);
    }

    public function testUs007TheOldestUnbilledMilestoneDecides(): void
    {
        $facts = $this->facts(unbilledDueDates: [$this->today()->modify('-6 days'), $this->today()->modify('-20 days')]);

        self::assertSame(Status::Red, (new UnbilledMilestoneCriterion(self::thresholds()->unbilledMilestone))->evaluate($this->indicators(), $facts)->status);
    }

    public function testUs007AProjectThatDoesNotExpectItsFirstReportYetIsNotPenalised(): void
    {
        $none = $this->facts(lastReportWeek: null, firstTimeWeek: null);
        $started = $this->facts(lastReportWeek: null, firstTimeWeek: $this->today());
        $criterion = new MissingWeeklyReportCriterion(self::thresholds()->weeklyReport);

        self::assertSame(Status::Green, $criterion->evaluate($this->indicators(), $none)->status);
        self::assertSame(Status::Green, $criterion->evaluate($this->indicators(), $started)->status);
    }

    public function testUs007AProjectStartedWithoutAnyReportOwesOneWeekPerFullWeekSinceItsFirstTime(): void
    {
        $facts = $this->facts(lastReportWeek: null, firstTimeWeek: $this->today()->modify('-14 days'));

        self::assertSame(Status::Red, (new MissingWeeklyReportCriterion(self::thresholds()->weeklyReport))->evaluate($this->indicators(), $facts)->status);
    }

    public function testUs007ASlipPastTheWeekdayOfTheReferenceDateStillCountsFromItsMonday(): void
    {
        $wednesday = new \DateTimeImmutable('2027-01-20');
        $facts = new StatusFacts($wednesday, [], null, $this->today()->modify('-7 days'), $this->today()->modify('-70 days'));

        self::assertSame(Status::Green, (new MissingWeeklyReportCriterion(self::thresholds()->weeklyReport))->evaluate($this->indicators(), $facts)->status);
    }

    public function testUs007EveryCriterionNamesItselfInFrenchAndOnlyTheWeeklyReportLeavesTheHealthAlone(): void
    {
        $affecting = array_filter(CriterionKey::cases(), static fn(CriterionKey $k): bool => $k->affectsHealth());

        self::assertCount(count(CriterionKey::cases()) - 1, $affecting);
        self::assertFalse(CriterionKey::MissingWeeklyReport->affectsHealth());
        foreach (CriterionKey::cases() as $key) {
            self::assertNotSame('', $key->label());
            self::assertNotSame('', $key->unit());
        }
    }

    public function testUs007AllSixCriteriaAreEvaluatedInTheDeclaredOrder(): void
    {
        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($this->indicators(), $this->facts());

        self::assertSame(CriterionKey::cases(), array_map(static fn($r) => $r->key, $status->criteria));
    }

    public function testUs007TheWorstCriterionDecidesAndTheOthersStayListedAsReasons(): void
    {
        $indicators = $this->indicators(drift: new Computed(Ratio::fromDecimal('0.12')), sold: new Computed(Ratio::fromInt(100)));
        $facts = $this->facts(unbilledDueDates: [$this->today()->modify('-8 days')]);

        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($indicators, $facts);

        self::assertSame(Status::Red, $status->status);
        self::assertSame(CriterionKey::Drift, $status->trigger()?->key);
        self::assertSame([CriterionKey::Drift, CriterionKey::UnbilledMilestone], array_map(static fn($r) => $r->key, $status->reasons()));
    }

    public function testUs007ASlippingWeeklyReportIsAReminderNotAHealthChange(): void
    {
        $facts = $this->facts(lastReportWeek: $this->today()->modify('-35 days'), firstTimeWeek: $this->today()->modify('-70 days'));

        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($this->indicators(), $facts);

        self::assertSame(Status::Green, $status->status);
        self::assertNull($status->trigger());
        self::assertSame([CriterionKey::MissingWeeklyReport], array_map(static fn($r) => $r->key, $status->reminders()));
        self::assertSame([], $status->reasons());
    }

    public function testUs007ANotEvaluableCriterionIsReportedAndNeverCountedAsGreen(): void
    {
        $indicators = $this->indicators(drift: new NotComputable(Reason::SoldDaysMissing), sold: new NotComputable(Reason::SoldDaysMissing));

        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($indicators, $this->facts());

        $keys = array_map(static fn($r) => $r->key, $status->notEvaluable());
        self::assertContains(CriterionKey::Drift, $keys);
        self::assertContains(CriterionKey::OverConsumption, $keys);
        self::assertNull($status->trigger());
    }

    public function testUs007MissingDataThatTheManagerMustFixKeepsTheProjectOrangeWithoutAnyTrigger(): void
    {
        $indicators = $this->indicators(drift: new NotComputable(Reason::SoldDaysMissing));

        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($indicators, $this->facts());

        self::assertSame(Status::Orange, $status->status);
        self::assertNull($status->trigger());
    }

    public function testUs007ChangingAThresholdChangesTheStatus(): void
    {
        $indicators = $this->indicators(drift: new Computed(Ratio::fromDecimal('0.07')));
        $loose = self::thresholds();
        $strict = StatusThresholds::fromArray(array_replace(ReferenceResults::thresholdValues(), ['derive' => ['orange' => 2, 'rouge' => 6]]));

        self::assertSame(Status::Orange, (new ProjectStatusCalculator($loose))->calculate($indicators, $this->facts())->status);
        self::assertSame(Status::Red, (new ProjectStatusCalculator($strict))->calculate($indicators, $this->facts())->status);
    }

    public function testUs007ThresholdsMustBeCompleteAndOrdered(): void
    {
        $seuils = ReferenceResults::thresholdValues();
        $missing = $seuils;
        unset($missing['derive']);
        $inverted = array_replace($seuils, ['derive' => ['orange' => 10, 'rouge' => 5]]);

        foreach ([$missing, $inverted, array_replace($seuils, ['derive' => ['orange' => 'x', 'rouge' => 5]])] as $invalid) {
            try {
                StatusThresholds::fromArray($invalid);
                self::fail('Invalid thresholds were accepted.');
            } catch (\InvalidArgumentException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function datasetProjects(): iterable
    {
        foreach (ReferenceResults::health() as $id => $health) {
            yield $id => [$id, $health];
        }
    }

    #[DataProvider('datasetProjects')]
    public function testUs007TheStatusOfEachProjectOfTheDatasetMatchesTheReference(string $id, string $expected): void
    {
        self::assertSame($expected, $this->statusOf(DatasetFacts::main(), $id)->status->value);
    }

    /** @return iterable<string, array{string}> */
    public static function datasetProjectIds(): iterable
    {
        foreach (array_keys(ReferenceResults::health()) as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('datasetProjectIds')]
    public function testUs007TheLateInvoicingOfEachProjectMatchesTheReference(string $id): void
    {
        $result = (new UnbilledMilestoneCriterion(self::thresholds()->unbilledMilestone))->evaluate($this->indicators(), DatasetFacts::main()->statusFacts($id));

        // The criterion measures the oldest late milestone in days: the reference holds the same count.
        self::assertSame((string) ReferenceResults::lateInvoicingDays($id), $result->value?->toDecimal(0));
    }

    /** @return iterable<string, array{string, string}> */
    public static function edgeCases(): iterable
    {
        $rows = array_map(static fn(string $l): array => str_getcsv($l, ';', '"', ''), file(DatasetFacts::dataPath() . '/cas-limites/attendus.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []);
        array_shift($rows);
        foreach ($rows as [$id, $status]) {
            yield (string) $id => [(string) $id, (string) $status];
        }
    }

    #[DataProvider('edgeCases')]
    public function testUs007TheEdgeCasesReproduceTheReferenceFile(string $id, string $expectedStatus): void
    {
        $status = $this->statusOf(DatasetFacts::edgeCases(), $id);

        self::assertSame($expectedStatus, $status->status->value);
        self::assertSame(ReferenceResults::edgeCaseTriggers()[$id], $status->trigger()?->key->value);
    }

    private function statusOf(DatasetFacts $dataset, string $id): \App\Pilotage\ProjectStatus
    {
        $indicators = (new ProjectCalculator())->calculate($dataset->facts($id));

        return (new ProjectStatusCalculator(self::thresholds()))->calculate($indicators, $dataset->statusFacts($id));
    }

    public function testUs007AStatusAlwaysCarriesItsSixCriteria(): void
    {
        $status = (new ProjectStatusCalculator(self::thresholds()))->calculate($this->indicators(), $this->facts());

        foreach (CriterionKey::cases() as $key) {
            self::assertSame($key, $status->result($key)->key);
        }
        $this->expectException(\LogicException::class);
        (new \App\Pilotage\ProjectStatus('T001', Status::Green, []))->result(CriterionKey::Drift);
    }

    private function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::MONDAY);
    }

    /** @param list<\DateTimeImmutable> $unbilledDueDates */
    private function facts(
        array $unbilledDueDates = [],
        ?\DateTimeImmutable $remainingEnteredOn = new \DateTimeImmutable(self::MONDAY),
        ?\DateTimeImmutable $lastReportWeek = null,
        ?\DateTimeImmutable $firstTimeWeek = null,
    ): StatusFacts {
        return new StatusFacts($this->today(), $unbilledDueDates, $remainingEnteredOn, $lastReportWeek, $firstTimeWeek);
    }

    /** An in-order project: every figure computable and well inside its thresholds unless a case says otherwise. */
    private function indicators(
        ?Indicator $drift = null,
        ?Indicator $soldMargin = null,
        ?Indicator $completionMargin = null,
        ?Ratio $consumed = null,
        ?Indicator $sold = null,
    ): ProjectIndicators {
        $zero = new Computed(Ratio::fromInt(0));
        return new ProjectIndicators(
            'T001',
            $consumed ?? Ratio::fromInt(10),
            Ratio::fromInt(10),
            $zero,
            $drift ?? $zero,
            $zero,
            $zero,
            $soldMargin ?? new Computed(Ratio::fromDecimal('0.3')),
            $completionMargin ?? new Computed(Ratio::fromDecimal('0.3')),
            $zero,
            0,
            $sold ?? new Computed(Ratio::fromInt(100)),
            new MarginTerms($zero, Ratio::fromInt(0), $zero, $zero, $zero, $zero),
        );
    }
}
