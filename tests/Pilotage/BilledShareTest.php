<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\BilledShare;
use App\Pilotage\Computed;
use App\Pilotage\Indicator;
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
 * PRJ-05 / TASK-153, docs/02 "Écart de marge et part facturée": invoiced over contract amount.
 * Expected values are `ecart_et_part_facturee` of data/resultats_attendus.json, calculated outside
 * the application.
 */
final class BilledShareTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function projects(): iterable
    {
        foreach (self::expected()->child('projets')->keys() as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('projects')]
    public function testTheShareOfAProjectIsTheOracleOne(string $id): void
    {
        $indicators = $this->indicators($id);

        $share = BilledShare::of($indicators->invoicedCents, $indicators->marginTerms->contract);

        $this->assertPercent(self::expected()->child('projets')->child($id), $share);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function sets(): iterable
    {
        yield 'projects of C01' => ['chef_de_projet_C01', ['P001', 'P002', 'P003', 'P004']];
        yield 'whole portfolio' => ['portefeuille', DatasetFacts::main()->projectIds()];
    }

    /** @param list<string> $ids */
    #[DataProvider('sets')]
    public function testTheShareOfASetIsTheRatioOfTheSums(string $key, array $ids): void
    {
        $figures = PortfolioFigures::of(array_map($this->indicators(...), $ids));

        $this->assertPercent(self::expected()->child($key), $figures->invoicedShare);
    }

    public function testNothingInvoicedIsAShareOfZeroNotAMissingDatum(): void
    {
        $share = BilledShare::of(0, new Computed(Ratio::fromInt(100_000)));

        self::assertInstanceOf(Computed::class, $share);
        self::assertTrue($share->value->isZero());
    }

    public function testAnAmountAboveTheContractIsNotCapped(): void
    {
        $share = BilledShare::of(125_000, new Computed(Ratio::fromInt(100_000)));

        self::assertInstanceOf(Computed::class, $share);
        self::assertTrue(Ratio::of(5, 4)->equals($share->value));
    }

    /** @return iterable<string, array{Indicator}> */
    public static function unusableContracts(): iterable
    {
        yield 'absent' => [new NotComputable(Reason::ContractAmountMissing)];
        yield 'zero' => [new Computed(Ratio::fromInt(0))];
        yield 'negative' => [new Computed(Ratio::fromInt(-100))];
    }

    #[DataProvider('unusableContracts')]
    public function testWithoutAPositiveContractAmountNothingIsDivided(Indicator $contract): void
    {
        $share = BilledShare::of(100, $contract);

        self::assertSame(Reason::ContractAmountMissing, $share->reason());
    }

    public function testOneProjectWithoutContractAmountMakesTheShareOfTheSetNotComputable(): void
    {
        $facts = DatasetFacts::main()->facts('P001');
        $without = (new ProjectCalculator())->calculate(new ProjectFacts($facts->projectId, $facts->soldDays, 0, $facts->consumed, $facts->remainingDays, $facts->invoicedCents));

        $figures = PortfolioFigures::of([$without, $this->indicators('P002')]);

        self::assertSame(Reason::ContractAmountMissing, $figures->invoicedShare->reason());
    }

    public function testTheShareOfAnEmptySetIsNotComputable(): void
    {
        self::assertInstanceOf(NotComputable::class, PortfolioFigures::of([])->invoicedShare);
    }

    private function assertPercent(ExpectedValues $expected, Indicator $share): void
    {
        self::assertInstanceOf(Computed::class, $share);
        self::assertSame(number_format($expected->float('part_facturee_pct'), 4, '.', ''), $share->value->percent()->toDecimal(4));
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
