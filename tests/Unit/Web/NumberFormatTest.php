<?php

declare(strict_types=1);

namespace App\Tests\Unit\Web;

use App\Pilotage\Ratio;
use App\Web\Portfolio\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** US-010 / PRJ-02: French display of the figures. Display only, nothing is calculated here. */
final class NumberFormatTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function days(): iterable
    {
        yield 'whole days carry no decimals' => ['214', '214'];
        yield 'half a day keeps its decimal, with a comma' => ['0.5', '0,5'];
        yield 'thousands are grouped with a narrow no-break space' => ['1234.25', "1\u{202F}234,25"];
        yield 'zero is a real zero' => ['0', '0'];
        yield 'trailing zeros are dropped' => ['12.50', '12,5'];
    }

    #[DataProvider('days')]
    public function testPrj02DaysAreShownInFrench(string $decimal, string $expected): void
    {
        self::assertSame($expected, NumberFormat::days(Ratio::fromDecimal($decimal)));
    }

    /** @return iterable<string, array{string, string}> */
    public static function drifts(): iterable
    {
        yield 'a positive drift carries a plus sign' => ['12.5', '+12,5 %'];
        yield 'a negative drift uses the minus sign' => ['-8.04', "\u{2212}8,0 %"];
        yield 'no drift is a plain zero' => ['0', '0,0 %'];
        yield 'a drift that rounds to zero loses its sign' => ['-0.01', '0,0 %'];
    }

    #[DataProvider('drifts')]
    public function testPrj02DriftIsShownAsASignedPercentage(string $percent, string $expected): void
    {
        self::assertSame($expected, NumberFormat::signedPercent(Ratio::fromDecimal($percent)));
    }
}
