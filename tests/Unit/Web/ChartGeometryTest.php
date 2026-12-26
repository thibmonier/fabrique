<?php

declare(strict_types=1);

namespace App\Tests\Unit\Web;

use App\Pilotage\Ratio;
use App\Web\Portfolio\ChartGeometry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** US-036: the gridlines and pixel positions of the charts. Pixels only: no day or amount is calculated here. */
final class ChartGeometryTest extends TestCase
{
    /** @param list<int> $expected */
    #[DataProvider('scales')]
    public function testTheScaleStartsAtZeroAndEndsAtOrAboveTheLargestValue(string $largest, array $expected): void
    {
        self::assertSame($expected, ChartGeometry::ticks(Ratio::fromDecimal($largest)));
    }

    /** @return iterable<string, array{string, list<int>}> */
    public static function scales(): iterable
    {
        yield 'the mockup landing (360 days)' => ['360', [0, 100, 200, 300, 400]];
        yield 'the mockup staffing (20 days)' => ['20', [0, 5, 10, 15, 20]];
        yield 'a few days' => ['3', [0, 1, 2, 3]];
        yield 'half a day' => ['0.5', [0, 1]];
        yield 'nothing' => ['0', [0, 1]];
        yield 'twelve days' => ['12', [0, 5, 10, 15]];
        yield 'a large project' => ['1830', [0, 500, 1000, 1500, 2000]];
    }

    public function testAValueIsPlacedBetweenTheBottomAndTheTopOfTheScale(): void
    {
        $geometry = new ChartGeometry(18.0, 258.0, 44.0, 580.0);

        self::assertSame(258.0, $geometry->y(Ratio::fromInt(0), 400));
        self::assertSame(18.0, $geometry->y(Ratio::fromInt(400), 400));
        self::assertEqualsWithDelta(66.0, $geometry->y(Ratio::fromInt(320), 400), 0.001, 'The mockup draws 320 sold days at y=66.');
        self::assertSame(44.0, $geometry->x(0.0));
        self::assertSame(580.0, $geometry->x(1.0));
    }

    public function testAPathListsItsVerticesWithOneDecimalAtMost(): void
    {
        self::assertSame('M44 258 L92.7 230.4 L385.1 129.6', ChartGeometry::path([[44.0, 258.0], [92.66, 230.4], [385.1, 129.6]]));
    }

    public function testDatesAreShortFrenchOnesWithTheMonthAbbreviatedLikeTheMockup(): void
    {
        self::assertSame('12 oct.', ChartGeometry::shortDate(new \DateTimeImmutable('2026-10-12')));
        self::assertSame('1 mars', ChartGeometry::shortDate(new \DateTimeImmutable('2027-03-01')));
        self::assertSame('4 janv.', ChartGeometry::shortDate(new \DateTimeImmutable('2027-01-04')));
        self::assertSame('1 févr.', ChartGeometry::shortDate(new \DateTimeImmutable('2027-02-01')));
    }
}
