<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Computed;
use App\Pilotage\Indicator;
use App\Pilotage\NotComputable;
use App\Pilotage\PortfolioFigures;
use App\Pilotage\ProjectCalculator;
use App\Pilotage\Ratio;
use PHPUnit\Framework\TestCase;

/**
 * US-023 / FR-015, TASK-122: the four figures of the manager's home are the "Entité" formulas of
 * docs/02 applied to the manager's projects. Expected values are the sums of the oracle
 * (data/resultats_attendus.json) for C01's projects P001 to P004, and the ratios of those sums
 * worked by hand: 1 087 / 1 040 - 1, (646 400 - 426 400) / 646 400, (646 400 - 445 670) / 646 400.
 */
final class PortfolioFiguresTest extends TestCase
{
    private const MANAGER_PROJECTS = ['P001', 'P002', 'P003', 'P004'];

    public function testTotalDriftIsTheDriftOfTheSumsNotTheMeanOfTheDrifts(): void
    {
        $figures = $this->figures(self::MANAGER_PROJECTS);

        self::assertSame('1087.00', $this->value($figures->landing)->toDecimal(2));
        self::assertSame('1040.00', $this->value($figures->sold)->toDecimal(2));
        self::assertSame('4.5', $this->value($figures->drift)->percent()->toDecimal(1));
    }

    public function testTotalMarginsAreTheRatioOfTheSumsNotTheMeanOfTheMargins(): void
    {
        $figures = $this->figures(self::MANAGER_PROJECTS);

        self::assertSame('34.0', $this->value($figures->soldMargin)->percent()->toDecimal(1));
        self::assertSame('31.1', $this->value($figures->completionMargin)->percent()->toDecimal(1));
    }

    public function testInvoicedShareOfTheContractsComesFromTheOracleInvoicedAmounts(): void
    {
        $oracle = $this->oracleProjects();
        $invoiced = array_sum(array_map(static fn(string $id): float => self::asFloat($oracle[$id]['facture'] ?? null), self::MANAGER_PROJECTS));
        $figures = $this->figures(self::MANAGER_PROJECTS);

        self::assertSame((int) round($invoiced * 100), $figures->invoicedCents);
        self::assertSame('64640000', $this->value($figures->contract)->toDecimal(0));
        self::assertSame('59', $this->value($figures->invoicedShare)->percent()->toDecimal(0));
    }

    public function testNoProjectGivesNotComputableFiguresNeverZero(): void
    {
        $figures = $this->figures([]);

        self::assertInstanceOf(NotComputable::class, $figures->drift);
        self::assertInstanceOf(NotComputable::class, $figures->soldMargin);
        self::assertInstanceOf(NotComputable::class, $figures->invoicedShare);
    }

    public function testOneProjectWithoutRemainingWorkMakesTheTotalLandingNotComputable(): void
    {
        $facts = DatasetFacts::main()->facts('P001');
        $withoutRemaining = new \App\Pilotage\ProjectFacts($facts->projectId, $facts->soldDays, $facts->contractCents, $facts->consumed, null, $facts->invoicedCents);
        $calculator = new ProjectCalculator();

        $figures = PortfolioFigures::of([$calculator->calculate($withoutRemaining), $calculator->calculate(DatasetFacts::main()->facts('P002'))]);

        self::assertInstanceOf(NotComputable::class, $figures->drift, 'a partial sum would understate the landing');
    }

    /** @param list<string> $ids */
    private function figures(array $ids): PortfolioFigures
    {
        $calculator = new ProjectCalculator();

        return PortfolioFigures::of(array_map(static fn(string $id) => $calculator->calculate(DatasetFacts::main()->facts($id)), $ids));
    }

    private function value(Indicator $indicator): Ratio
    {
        self::assertInstanceOf(Computed::class, $indicator);

        return $indicator->value;
    }

    private static function asFloat(mixed $value): float
    {
        self::assertIsNumeric($value);

        return (float) $value;
    }

    /** @return array<string, array<string, mixed>> */
    private function oracleProjects(): array
    {
        $oracle = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($oracle);
        self::assertIsArray($oracle['projets']);
        $projects = [];
        foreach ($oracle['projets'] as $id => $project) {
            self::assertIsArray($project);
            $projects[(string) $id] = array_filter($project, \is_string(...), ARRAY_FILTER_USE_KEY);
        }

        return $projects;
    }
}
