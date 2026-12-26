<?php

declare(strict_types=1);

namespace App\Tests\Unit\Web;

use App\Pilotage\Ratio;
use App\Web\Portfolio\StaffingTotal;
use App\Web\Portfolio\StaffingView;
use PHPUnit\Framework\TestCase;

/**
 * US-035, TASK-106: the figures a page title states come from the calculation, never from a frozen
 * text. The view aggregates what Pilotage produced; it calculates no new rule.
 */
final class PageHeadlineTest extends TestCase
{
    public function testTheUncoveredTotalIsTheSumOfTheWeeks(): void
    {
        $view = new StaffingView([], [], [
            $this->week('2027-01-18', '4'),
            $this->week('2027-01-25', '0'),
            $this->week('2027-02-01', '2.5'),
        ]);

        self::assertSame('6.5', $view->uncoveredTotal()->toDecimal(1));
        self::assertSame(2, $view->weeksWithAnUncoveredNeed());
    }

    public function testAStaffingWithoutAnyGapSaysZeroAndNotNothing(): void
    {
        $view = new StaffingView([], [], [$this->week('2027-01-18', '0')]);

        self::assertTrue($view->uncoveredTotal()->isZero());
        self::assertSame(0, $view->weeksWithAnUncoveredNeed());
    }

    public function testAnEmptyStaffingIsZeroToo(): void
    {
        $view = new StaffingView([], [], []);

        self::assertTrue($view->uncoveredTotal()->isZero());
        self::assertSame(0, $view->weeksWithAnUncoveredNeed());
    }

    private function week(string $day, string $uncovered): StaffingTotal
    {
        return new StaffingTotal(new \DateTimeImmutable($day), Ratio::fromDecimal($uncovered), Ratio::fromInt(0));
    }
}
