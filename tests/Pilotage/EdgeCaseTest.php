<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Pilotage\ConsumedLine;
use App\Pilotage\Indicator;
use App\Pilotage\NotComputable;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectFacts;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;
use PHPUnit\Framework\TestCase;

/**
 * US-005 / PRJ-02, NFR-013: the cases of docs/02 "Cas limites à tester". "Not computable" is a
 * returned value, never an exception and never a zero: a zero would be a wrong figure displayed
 * as a true one.
 */
final class EdgeCaseTest extends TestCase
{
    public function testPrj02SoldDaysAbsentMakeDriftSoldMarginAndLostMarginNotComputable(): void
    {
        $indicators = $this->fromDataset('L002');

        foreach ([$indicators->drift, $indicators->soldMargin, $indicators->lostMargin] as $indicator) {
            self::assertSame(Reason::SoldDaysMissing, $this->reason($indicator));
        }
        self::assertSame([Reason::SoldDaysMissing], $indicators->reasons());
        self::assertSame(Status::Orange, $indicators->minimumStatus());
    }

    public function testPrj02SoldDaysAtZeroAreTreatedLikeAbsentDaysAndDoNotDivideByZero(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(soldDays: Ratio::fromInt(0)));

        self::assertSame(Reason::SoldDaysMissing, $this->reason($indicators->drift));
        self::assertSame(Reason::SoldDaysMissing, $this->reason($indicators->soldMargin));
        self::assertSame(Reason::SoldDaysMissing, $this->reason($indicators->lostMargin));
        self::assertSame(Status::Orange, $indicators->minimumStatus());
        // What does not depend on the sold days is still computed.
        self::assertInstanceOf(Computed::class, $indicators->landing);
        self::assertInstanceOf(Computed::class, $indicators->progress);
    }

    public function testPrj02NegativeSoldDaysAreNotUsable(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(soldDays: Ratio::fromInt(-5)));

        self::assertSame(Reason::SoldDaysMissing, $this->reason($indicators->drift));
    }

    public function testPrj02NoRemainingWorkEnteredMakesLandingNotComputableAndEverythingThatNeedsItToo(): void
    {
        $indicators = $this->fromDataset('L003');

        self::assertSame(Reason::RemainingMissing, $this->reason($indicators->landing));
        foreach ([$indicators->drift, $indicators->progress, $indicators->producedRevenue, $indicators->completionMargin, $indicators->lostMargin] as $indicator) {
            self::assertSame(Reason::RemainingMissing, $this->reason($indicator));
        }
        self::assertNull($indicators->remainingDays);
        self::assertSame(Status::Orange, $indicators->minimumStatus());
        // The sold margin needs no remaining work: it stays computable.
        self::assertInstanceOf(Computed::class, $indicators->soldMargin);
    }

    public function testPrj02RemainingWorkAtZeroIsAnEntryNotAnAbsence(): void
    {
        $indicators = $this->fromDataset('L004');

        self::assertInstanceOf(Computed::class, $indicators->landing);
        self::assertSame([], $indicators->reasons());
    }

    public function testPrj02NothingConsumedAndNothingLeftGivesZeroPercentProgressWithoutDivisionByZero(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(consumed: [], remaining: Ratio::fromInt(0)));

        self::assertSame('0.0', $this->value($indicators->progress)->percent()->toDecimal(1));
        self::assertSame('0.00', $this->value($indicators->landing)->toDecimal(2));
        self::assertSame('-100.0', $this->value($indicators->drift)->percent()->toDecimal(1));
        self::assertSame('0.00', $this->value($indicators->producedRevenue)->toDecimal(2));
    }

    public function testPrj02WithNoTimeAtAllTheAverageCostIsUnknownSoMarginsAreNotComputableButNoCorrectionIsAsked(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(consumed: [], remaining: Ratio::fromInt(40)));

        foreach ([$indicators->soldMargin, $indicators->completionMargin, $indicators->lostMargin] as $indicator) {
            self::assertSame(Reason::CostBasisMissing, $this->reason($indicator));
        }
        self::assertSame(Status::Green, $indicators->minimumStatus(), 'A project that has not started is not orange for that reason');
        self::assertNotEmpty($indicators->reasons());
    }

    public function testPrj02ContractAmountAtZeroMakesMarginsNotComputableAndAsksForACorrection(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(contractCents: 0));

        self::assertSame(Reason::ContractAmountMissing, $this->reason($indicators->soldMargin));
        self::assertSame(Reason::ContractAmountMissing, $this->reason($indicators->completionMargin));
        self::assertSame(Reason::ContractAmountMissing, $this->reason($indicators->producedRevenue));
        self::assertSame(Status::Orange, $indicators->minimumStatus());
    }

    public function testPrj02TwoMissingDataAreBothReportedOnceEach(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(soldDays: null, remaining: null));

        self::assertEqualsCanonicalizing([Reason::SoldDaysMissing, Reason::RemainingMissing], $indicators->reasons());
    }

    public function testPrj02EveryReasonCarriesAFrenchMessageAndWhetherItAsksForACorrection(): void
    {
        foreach (Reason::cases() as $reason) {
            self::assertNotSame('', $reason->message());
            self::assertSame(Reason::CostBasisMissing !== $reason, $reason->requestsCorrection());
            self::assertSame($reason->requestsCorrection(), null !== $reason->request());
        }
    }

    public function testPrj02DriftOfExactlyTenPercentIsExactlyOneTenthWithNoFloatingPointError(): void
    {
        $indicators = $this->fromDataset('L001');

        // 110 / 100 - 1 in floating point is 0.10000000000000009: a threshold ("> 10 %") would fire.
        self::assertSame(0, $this->value($indicators->drift)->compareTo(Ratio::of(1, 10)));
        self::assertSame([], $indicators->reasons());
    }

    public function testPrj02ConsumedAboveSoldStaysComputable(): void
    {
        $indicators = $this->fromDataset('L004');

        // L004 sells 20 days (data/cas-limites/projets.csv) and has consumed 21.
        self::assertSame(1, $indicators->consumedDays->compareTo(Ratio::fromInt(20)));
        self::assertSame(Status::Green, $indicators->minimumStatus(), 'The red status of an overrun belongs to the status rules (US-007)');
    }

    public function testPrj02NoProjectOfTheEdgeCaseFileMakesTheCalculationThrow(): void
    {
        $dataset = DatasetFacts::edgeCases();
        foreach ($dataset->projectIds() as $id) {
            $indicators = (new ProjectCalculator())->calculate($dataset->facts($id));
            self::assertSame($id, $indicators->projectId);
        }
    }

    private function fromDataset(string $id): ProjectIndicators
    {
        return (new ProjectCalculator())->calculate(DatasetFacts::edgeCases()->facts($id));
    }

    /** @param list<ConsumedLine>|null $consumed */
    private function facts(?Ratio $soldDays = new Ratio(100, 1), int $contractCents = 6_000_000, ?array $consumed = null, ?Ratio $remaining = new Ratio(50, 1)): ProjectFacts
    {
        return new ProjectFacts('PX', $soldDays, $contractCents, $consumed ?? [new ConsumedLine(Ratio::fromInt(60), 40_000)], $remaining, 0);
    }

    private function reason(Indicator $indicator): Reason
    {
        self::assertInstanceOf(NotComputable::class, $indicator);

        return $indicator->reason;
    }

    private function value(Indicator $indicator): Ratio
    {
        self::assertInstanceOf(Computed::class, $indicator);

        return $indicator->value;
    }
}
