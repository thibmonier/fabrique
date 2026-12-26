<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Ratio;
use App\Pilotage\Staffing;
use PHPUnit\Framework\TestCase;

/**
 * US-013 / TASK-092, PRJ-08: the uncovered need is the sum, per profile, of (need - assigned) when
 * positive (docs/02). The rule is pure: it knows no database, no framework and no clock.
 */
final class StaffingTest extends TestCase
{
    public function testTheUncoveredNeedIsTheNeedMinusWhatIsAssignedForTheProfile(): void
    {
        $coverage = (new Staffing())->coverage(['Dév. back' => self::days('20')], ['Dév. back' => self::days('16')]);

        self::assertSame('4.00', (new Staffing())->uncovered($coverage)->toDecimal(2));
    }

    public function testAFullyCoveredNeedLeavesNothingUncovered(): void
    {
        $coverage = (new Staffing())->coverage(['Dév. back' => self::days('18'), 'Dév. front' => self::days('2')], ['Dév. back' => self::days('18'), 'Dév. front' => self::days('2')]);

        self::assertTrue((new Staffing())->uncovered($coverage)->isZero());
    }

    public function testASurplusOnOneProfileDoesNotCoverAGapOnAnother(): void
    {
        // docs/02: "par projet, semaine et profil" -- a surplus of back developers staffs no UX designer.
        $coverage = (new Staffing())->coverage(
            ['Dév. back' => self::days('4'), 'UX / UI' => self::days('4')],
            ['Dév. back' => self::days('6')],
        );

        self::assertSame('4.00', (new Staffing())->uncovered($coverage)->toDecimal(2));
    }

    public function testADayAssignedToAProfileNobodyNeededIsNotANeed(): void
    {
        $coverage = (new Staffing())->coverage(['QA' => self::days('2')], ['QA' => self::days('2'), 'Dév. front' => self::days('5')]);

        self::assertSame(['QA'], array_map(static fn($line): string => $line->profile, $coverage));
        self::assertTrue((new Staffing())->uncovered($coverage)->isZero());
    }

    public function testQuarterDaysAddUpExactly(): void
    {
        $coverage = (new Staffing())->coverage(['Dév. back' => self::days('0.3')], ['Dév. back' => self::days('0.1')->add(self::days('0.2'))]);

        self::assertTrue((new Staffing())->uncovered($coverage)->isZero(), '0.1 + 0.2 days cover 0.3 days exactly, as a float would not');
    }

    public function testEightWeeksStartAtTheReferenceDate(): void
    {
        $weeks = (new Staffing())->weeks(new \DateTimeImmutable('2027-01-18'));

        self::assertSame(['2027-01-18', '2027-01-25', '2027-02-01', '2027-02-08', '2027-02-15', '2027-02-22', '2027-03-01', '2027-03-08'], array_map(static fn(\DateTimeImmutable $d): string => $d->format('Y-m-d'), $weeks));
    }

    public function testTheHorizonFollowsTheReferenceDateItIsGiven(): void
    {
        $weeks = (new Staffing())->weeks(new \DateTimeImmutable('2027-02-01'));

        self::assertSame('2027-02-01', $weeks[0]->format('Y-m-d'));
        self::assertSame('2027-03-22', $weeks[7]->format('Y-m-d'));
    }

    public function testAWeekStartsOnItsMondayWhateverDayTheReferenceFallsOn(): void
    {
        $weeks = (new Staffing())->weeks(new \DateTimeImmutable('2027-01-22'));

        self::assertSame('2027-01-18', $weeks[0]->format('Y-m-d'));
    }

    private static function days(string $decimal): Ratio
    {
        return Ratio::fromDecimal($decimal);
    }
}
