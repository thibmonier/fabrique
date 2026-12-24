<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Ratio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** US-005 / NFR-012: exact arithmetic, docs/02 "Conventions": no floating point in a threshold. */
final class RatioTest extends TestCase
{
    public function testPrj02AFractionIsReducedAndItsSignCarriedByTheNumerator(): void
    {
        self::assertTrue((new Ratio(2, 4))->equals(new Ratio(1, 2)));
        self::assertTrue((new Ratio(1, -2))->equals(new Ratio(-1, 2)));
    }

    public function testPrj02ADenominatorOfZeroIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Ratio(1, 0);
    }

    public function testPrj02DividingByZeroIsRefused(): void
    {
        $this->expectException(\DivisionByZeroError::class);

        Ratio::fromInt(1)->div(Ratio::fromInt(0));
    }

    public function testPrj02ArithmeticIsExact(): void
    {
        $tenth = Ratio::of(1, 10);

        self::assertTrue($tenth->add(Ratio::of(2, 10))->equals(Ratio::of(3, 10)), '0.1 + 0.2 = 0.3, unlike floats');
        self::assertTrue(Ratio::of(3, 4)->sub(Ratio::of(1, 4))->equals(Ratio::of(1, 2)));
        self::assertTrue(Ratio::of(2, 3)->mul(Ratio::of(3, 4))->equals(Ratio::of(1, 2)));
        self::assertTrue(Ratio::of(1, 2)->div(Ratio::of(1, 4))->equals(Ratio::fromInt(2)));
    }

    public function testPrj02ComparisonAndSignPredicates(): void
    {
        self::assertSame(-1, Ratio::of(1, 3)->compareTo(Ratio::of(1, 2)));
        self::assertSame(1, Ratio::of(2, 3)->compareTo(Ratio::of(1, 2)));
        self::assertSame(0, Ratio::of(2, 4)->compareTo(Ratio::of(1, 2)));
        self::assertTrue(Ratio::fromInt(0)->isZero());
        self::assertFalse(Ratio::of(1, 9)->isZero());
        self::assertTrue(Ratio::of(1, 9)->isPositive());
        self::assertFalse(Ratio::fromInt(0)->isPositive());
        self::assertFalse(Ratio::of(-1, 9)->isPositive());
    }

    #[DataProvider('decimals')]
    public function testPrj02ADecimalStringBecomesAnExactFraction(string $text, Ratio $expected): void
    {
        self::assertTrue(Ratio::fromDecimal($text)->equals($expected), $text);
    }

    /** @return iterable<string, array{string, Ratio}> */
    public static function decimals(): iterable
    {
        yield 'integer' => ['214', Ratio::fromInt(214)];
        yield 'half' => ['0.5', Ratio::of(1, 2)];
        yield 'trailing zeros' => ['12.50', Ratio::of(25, 2)];
        yield 'negative' => ['-0.25', Ratio::of(-1, 4)];
        yield 'explicit plus' => ['+3', Ratio::fromInt(3)];
    }

    #[DataProvider('invalidDecimals')]
    public function testPrj02AnInvalidDecimalStringIsRefused(string $text): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Ratio::fromDecimal($text);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDecimals(): iterable
    {
        yield 'empty' => [''];
        yield 'letters' => ['abc'];
        yield 'comma' => ['1,5'];
        yield 'two points' => ['1.2.3'];
    }

    #[DataProvider('roundings')]
    public function testPrj02DisplayRoundsHalfAwayFromZero(Ratio $ratio, int $scale, string $expected): void
    {
        self::assertSame($expected, $ratio->toDecimal($scale));
    }

    /** @return iterable<string, array{Ratio, int, string}> */
    public static function roundings(): iterable
    {
        yield 'exact' => [Ratio::of(25, 2), 1, '12.5'];
        yield 'padded' => [Ratio::fromInt(3), 2, '3.00'];
        yield 'up' => [Ratio::of(2, 3), 2, '0.67'];
        yield 'half up' => [Ratio::of(1, 8), 2, '0.13'];
        yield 'negative half' => [Ratio::of(-1, 8), 2, '-0.13'];
        yield 'negative small stays signed only if non zero' => [Ratio::of(-1, 1000), 1, '0.0'];
        yield 'integer scale' => [Ratio::of(7, 2), 0, '4'];
        yield 'negative' => [Ratio::of(-5, 4), 1, '-1.3'];
    }

    public function testPrj02APercentIsTheFractionTimesOneHundred(): void
    {
        self::assertSame('12.5', Ratio::of(1, 8)->percent()->toDecimal(1));
    }

    public function testPrj02ANegativeScaleIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Ratio::fromInt(1)->toDecimal(-1);
    }
}
