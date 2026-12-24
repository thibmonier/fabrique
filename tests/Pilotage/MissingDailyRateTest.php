<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\ConsumedLine;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectFacts;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use App\Pilotage\Status;
use PHPUnit\Framework\TestCase;

/**
 * A time entry whose profile carries no daily rate is a hole in the reference data, not a technical
 * fault. docs/02 asks for an alert: the margins say they cannot be computed and ask for the
 * correction, the figures in days keep their value, and nothing raises an exception.
 */
final class MissingDailyRateTest extends TestCase
{
    public function testTheThreeMarginsAreNotComputableAndNameTheMissingRate(): void
    {
        $indicators = $this->calculate();

        self::assertSame(Reason::DailyRateMissing, $indicators->soldMargin->reason());
        self::assertSame(Reason::DailyRateMissing, $indicators->completionMargin->reason());
        self::assertSame(Reason::DailyRateMissing, $indicators->lostMargin->reason());
    }

    public function testFiguresThatNeedNoCostKeepTheirValue(): void
    {
        $indicators = $this->calculate();

        // Hiding these too would lose information the manager already has: they are counted in days.
        self::assertNull($indicators->landing->reason());
        self::assertNull($indicators->drift->reason());
        self::assertNull($indicators->progress->reason());
        self::assertNull($indicators->producedRevenue->reason());
    }

    public function testTheProjectTurnsOrangeAndAsksForTheCorrection(): void
    {
        $indicators = $this->calculate();

        self::assertSame(Status::Orange, $indicators->minimumStatus());
        self::assertContains(Reason::DailyRateMissing, $indicators->reasons());
        self::assertSame(
            'Corriger le coût journalier du profil concerné dans le référentiel.',
            Reason::DailyRateMissing->request(),
        );
    }

    public function testAProjectWhoseRatesAreAllKnownIsUnaffected(): void
    {
        $indicators = (new ProjectCalculator())->calculate($this->facts(50_000));

        self::assertNull($indicators->soldMargin->reason());
        self::assertSame(Status::Green, $indicators->minimumStatus());
    }

    private function calculate(): ProjectIndicators
    {
        return (new ProjectCalculator())->calculate($this->facts(null));
    }

    private function facts(?int $secondLineCostCents): ProjectFacts
    {
        return new ProjectFacts(
            'P001',
            Ratio::fromDecimal('50'),
            10_000_000,
            [
                new ConsumedLine(Ratio::fromDecimal('30'), 50_000),
                new ConsumedLine(Ratio::fromDecimal('10'), $secondLineCostCents),
            ],
            Ratio::fromDecimal('20'),
            0,
        );
    }
}
