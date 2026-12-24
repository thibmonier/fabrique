<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\DriftThreshold;
use App\Pilotage\Ratio;
use App\Pilotage\Status;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The drift criterion of docs/02: orange past 5 %, red past 10 %. One of the six criteria the
 * project's health is made of (US-007); the screen reads it to colour the drift (docs/04).
 */
final class DriftThresholdTest extends TestCase
{
    /** @return iterable<string, array{string, Status}> */
    public static function drifts(): iterable
    {
        yield 'under budget stays green, a negative sign is not bad news' => ['-8', Status::Green];
        yield 'on target' => ['0', Status::Green];
        yield 'just under the first threshold' => ['5', Status::Green];
        yield 'just past the first threshold' => ['5.01', Status::Orange];
        yield 'at the second threshold' => ['10', Status::Orange];
        yield 'just past the second threshold' => ['10.01', Status::Red];
        yield 'well past it' => ['12.5', Status::Red];
    }

    #[DataProvider('drifts')]
    public function testTheDriftInPercentChoosesTheStatus(string $percent, Status $expected): void
    {
        self::assertSame($expected, DriftThreshold::of(Ratio::fromDecimal($percent)));
    }
}
