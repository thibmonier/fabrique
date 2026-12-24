<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\ProjectFacts;
use App\Pilotage\Ratio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * US-005 / PRJ-02, FR-002, NFR-012: every figure comes from data/resultats_attendus.json, the
 * oracle recomputed separately from the CSV files. None is typed by hand here. When the
 * calculation disagrees with the file, the calculation is wrong.
 */
final class CalculationTest extends TestCase
{
    /** @return iterable<string, array{string, array<mixed, mixed>}> */
    public static function expectedProjects(): iterable
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($oracle);
        $projects = $oracle['projets'];
        self::assertIsArray($projects);
        foreach ($projects as $id => $expected) {
            self::assertIsArray($expected);
            yield (string) $id => [(string) $id, $expected];
        }
    }

    /** @param array<mixed, mixed> $expected */
    #[DataProvider('expectedProjects')]
    public function testPrj02ConsumedRemainingAndLandingMatchTheOracle(string $id, array $expected): void
    {
        $indicators = $this->indicators($id);

        self::assertSame($this->decimal($expected['consomme'], 2), $indicators->consumedDays->toDecimal(2), "Consumed days of $id");
        self::assertNotNull($indicators->remainingDays);
        self::assertSame($this->decimal($expected['reste'], 2), $indicators->remainingDays->toDecimal(2), "Remaining days of $id");
        self::assertSame($this->decimal($expected['atterrissage'], 2), $this->value($indicators->landing)->toDecimal(2), "Landing of $id");
    }

    /** @param array<mixed, mixed> $expected */
    #[DataProvider('expectedProjects')]
    public function testPrj02DriftAndProgressMatchTheOracleToTheDisplayedDecimals(string $id, array $expected): void
    {
        $indicators = $this->indicators($id);

        self::assertSame($this->decimal($expected['derive_pct'], 2), $this->value($indicators->drift)->percent()->toDecimal(2), "Drift of $id");
        self::assertSame($this->decimal($expected['avancement_pct'], 2), $this->value($indicators->progress)->percent()->toDecimal(2), "Progress of $id");
    }

    /** @param array<mixed, mixed> $expected */
    #[DataProvider('expectedProjects')]
    public function testPrj04MarginsMatchTheOracle(string $id, array $expected): void
    {
        $indicators = $this->indicators($id);

        self::assertSame($this->decimal($expected['marge_vendue_pct'], 2), $this->value($indicators->soldMargin)->percent()->toDecimal(2), "Sold margin of $id");
        self::assertSame($this->decimal($expected['marge_terminaison_pct'], 2), $this->value($indicators->completionMargin)->percent()->toDecimal(2), "Completion margin of $id");
        self::assertSame($this->decimal($expected['marge_perdue'], 2), $this->euros($indicators->lostMargin), "Lost margin of $id");
    }

    /** @param array<mixed, mixed> $expected */
    #[DataProvider('expectedProjects')]
    public function testPrj02ProducedRevenueAndInvoicedMatchTheOracle(string $id, array $expected): void
    {
        $indicators = $this->indicators($id);

        self::assertSame($this->decimal($expected['ca_produit'], 2), $this->euros($indicators->producedRevenue), "Produced revenue of $id");
        self::assertSame($this->decimal($expected['facture'], 2), number_format($indicators->invoicedCents / 100, 2, '.', ''), "Invoiced of $id");
    }

    public function testPrj02PortalP001GivesAThreeHundredAndSixtyDayLandingAndAPlus12Point5PercentDrift(): void
    {
        $indicators = $this->indicators('P001');

        self::assertTrue($this->value($indicators->landing)->equals(Ratio::fromInt(360)));
        self::assertTrue($this->value($indicators->drift)->equals(Ratio::of(1, 8)), 'Exactly 360 / 320 - 1');
        self::assertSame('12.5', $this->value($indicators->drift)->percent()->toDecimal(1));
    }

    public function testPrj02TheSameFactsAlwaysGiveTheSameFigures(): void
    {
        self::assertEquals($this->indicators('P003'), $this->indicators('P003'));
    }

    public function testPrj04DifferentDailyCostsAreWeightedByConsumedDays(): void
    {
        $facts = new ProjectFacts('PX', Ratio::fromInt(100), 10_000_000, [
            new \App\Pilotage\ConsumedLine(Ratio::fromInt(30), 30_000),
            new \App\Pilotage\ConsumedLine(Ratio::fromInt(10), 50_000),
        ], Ratio::fromInt(40), 0);

        $indicators = (new ProjectCalculator())->calculate($facts);

        // Average cost = (30 x 300 + 10 x 500) / 40 = 350 per day; lost margin = (80 - 100) x 350.
        self::assertSame('-7000.00', $this->euros($indicators->lostMargin));
        // (100 000 - 100 x 350) / 100 000 = 65 %.
        self::assertSame('65.00', $this->value($indicators->soldMargin)->percent()->toDecimal(2));
    }

    private function indicators(string $id): \App\Pilotage\ProjectIndicators
    {
        return (new ProjectCalculator())->calculate(DatasetFacts::main()->facts($id));
    }

    private function value(Indicator $indicator): Ratio
    {
        self::assertInstanceOf(Computed::class, $indicator);

        return $indicator->value;
    }

    private function euros(Indicator $indicator): string
    {
        return $this->value($indicator)->div(Ratio::fromInt(100))->toDecimal(2);
    }

    private function decimal(mixed $value, int $scale): string
    {
        self::assertIsNumeric($value);

        return number_format((float) $value, $scale, '.', '');
    }
}
