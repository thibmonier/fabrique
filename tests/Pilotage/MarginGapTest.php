<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\MarginGap;
use App\Pilotage\NotComputable;
use App\Pilotage\PortfolioFigures;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectFacts;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\Ratio;
use App\Pilotage\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * PRJ-04 / TASK-153, docs/02 "Écart de marge et part facturée": sold margin minus completion
 * margin, on the unrounded margins. Expected values are `ecart_et_part_facturee` of
 * data/resultats_attendus.json, in points, calculated outside the application.
 */
final class MarginGapTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function projects(): iterable
    {
        foreach (self::expected()->child('projets')->keys() as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('projects')]
    public function testTheGapOfAProjectIsTheOracleOne(string $id): void
    {
        $indicators = $this->indicators($id);

        $gap = MarginGap::between($indicators->soldMargin, $indicators->completionMargin);

        $this->assertPoints(self::expected()->child('projets')->child($id), $gap);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function sets(): iterable
    {
        yield 'projects of C01' => ['chef_de_projet_C01', ['P001', 'P002', 'P003', 'P004']];
        yield 'whole portfolio' => ['portefeuille', DatasetFacts::main()->projectIds()];
    }

    /** @param list<string> $ids */
    #[DataProvider('sets')]
    public function testTheGapOfASetIsTheGapOfItsTotalMargins(string $key, array $ids): void
    {
        $figures = PortfolioFigures::of(array_map($this->indicators(...), $ids));

        $gap = MarginGap::between($figures->soldMargin, $figures->completionMargin);

        $this->assertPoints(self::expected()->child($key), $gap);
    }

    public function testAGainIsANegativeGap(): void
    {
        $gap = MarginGap::between(new Computed(Ratio::of(1, 10)), new Computed(Ratio::of(3, 25)));

        self::assertInstanceOf(Computed::class, $gap);
        self::assertTrue(Ratio::of(-1, 50)->equals($gap->value));
    }

    public function testEqualNullMarginsGiveAZeroGap(): void
    {
        $gap = MarginGap::between(new Computed(Ratio::fromInt(0)), new Computed(Ratio::fromInt(0)));

        self::assertInstanceOf(Computed::class, $gap);
        self::assertTrue($gap->value->isZero());
    }

    public function testAMissingSoldMarginGivesItsReasonNeverAZero(): void
    {
        $gap = MarginGap::between(new NotComputable(Reason::SoldDaysMissing), new Computed(Ratio::of(1, 4)));

        self::assertSame(Reason::SoldDaysMissing, $gap->reason());
    }

    public function testAMissingCompletionMarginGivesItsReasonNeverAZero(): void
    {
        $gap = MarginGap::between(new Computed(Ratio::of(1, 4)), new NotComputable(Reason::RemainingMissing));

        self::assertSame(Reason::RemainingMissing, $gap->reason());
    }

    public function testWithoutAContractAmountTheGapIsNotComputable(): void
    {
        $facts = DatasetFacts::main()->facts('P001');
        $indicators = (new ProjectCalculator())->calculate(new ProjectFacts($facts->projectId, $facts->soldDays, 0, $facts->consumed, $facts->remainingDays, $facts->invoicedCents));

        $gap = MarginGap::between($indicators->soldMargin, $indicators->completionMargin);

        self::assertSame(Reason::ContractAmountMissing, $gap->reason());
    }

    public function testTheGapOfAnEmptySetIsNotComputable(): void
    {
        $figures = PortfolioFigures::of([]);

        self::assertInstanceOf(NotComputable::class, MarginGap::between($figures->soldMargin, $figures->completionMargin));
    }

    private function assertPoints(ExpectedValues $expected, Indicator $gap): void
    {
        self::assertInstanceOf(Computed::class, $gap);
        self::assertSame(number_format($expected->float('ecart_de_marge_points'), 4, '.', ''), $gap->value->percent()->toDecimal(4));
    }

    private function indicators(string $id): ProjectIndicators
    {
        return (new ProjectCalculator())->calculate(DatasetFacts::main()->facts($id));
    }

    private static function expected(): ExpectedValues
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);

        return (new ExpectedValues(\is_array($oracle) ? $oracle : []))->child('ecart_et_part_facturee');
    }
}
