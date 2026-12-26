<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\ConsumptionCurve;
use App\Pilotage\ConsumptionSeries;
use App\Pilotage\Ratio;
use PHPUnit\Framework\TestCase;

/**
 * US-036 / TASK-110, FR-002, NFR-010: the cumulative consumption and the landing history behind the
 * chart of the project sheet. The landing is the rule of docs/02 (consumed + remaining work), called
 * from ProjectCalculator and never rewritten; this series only chooses which weeks and which entry
 * each date reads. Pure: no database, no framework, no clock.
 *
 * The oracle is `projets.*.consomme` and `.atterrissage` of data/resultats_attendus.json, the figures
 * the curve must end on for every project of the fictional dataset.
 */
final class ConsumptionSeriesTest extends TestCase
{
    public function testTheCurveEndsOnTheOraclesConsumedAndLandingOfEveryProject(): void
    {
        $oracle = self::oracle();
        $checked = 0;
        foreach ($oracle as $id => $expected) {
            $curve = (new ConsumptionSeries())->build(self::weeks($id), self::remaining($id), self::sold($id), new \DateTimeImmutable('2027-01-18'));

            self::assertNotNull($curve, $id);
            $last = $curve->last();
            self::assertSame(self::days(Ratio::fromDecimal(number_format($expected['consomme'], 2, '.', ''))), self::days($last->consumed), "Consommé de $id");
            self::assertSame(self::days(Ratio::fromDecimal(number_format($expected['atterrissage'], 2, '.', ''))), self::days($last->landing), "Atterrissage de $id");
            ++$checked;
        }
        self::assertSame(12, $checked);
    }

    public function testTheConsumedOfEachDateCountsTheWeeksStartedBeforeIt(): void
    {
        $curve = (new ConsumptionSeries())->build(self::weeks('P001'), self::remaining('P001'), self::sold('P001'), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        self::assertSame(
            ['2026-09-21' => '0', '2026-09-28' => '6', '2026-10-05' => '12', '2026-10-12' => '18', '2026-10-19' => '32', '2026-10-26' => '46',
                '2026-11-02' => '62', '2026-11-09' => '78', '2026-11-16' => '93', '2026-11-23' => '108', '2026-11-30' => '123', '2026-12-07' => '138',
                '2026-12-14' => '152', '2026-12-21' => '166', '2026-12-28' => '177', '2027-01-04' => '188', '2027-01-11' => '201', '2027-01-18' => '214'],
            self::series($curve, 'consumed'),
        );
    }

    public function testTheLandingStartsAtTheFirstRemainingEntryAndReadsTheLatestOneUpToEachDate(): void
    {
        $curve = (new ConsumptionSeries())->build(self::weeks('P001'), self::remaining('P001'), self::sold('P001'), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        // 2027-01-11 reads the three lots entered that day (92 + 30 + 29), not the "Global" line of the week before.
        self::assertSame(
            ['2026-11-30' => '320', '2026-12-07' => '322', '2026-12-14' => '326', '2026-12-21' => '331',
                '2026-12-28' => '338', '2027-01-04' => '344', '2027-01-11' => '352', '2027-01-18' => '360'],
            array_filter(self::series($curve, 'landing'), static fn(?string $v): bool => null !== $v),
        );
        self::assertNull(self::series($curve, 'landing')['2026-11-23'], 'Avant la première saisie, l’atterrissage n’est pas calculable : il n’est pas dessiné.');
    }

    public function testTheSoldDaysAreCarriedForTheReferenceLine(): void
    {
        $curve = (new ConsumptionSeries())->build(self::weeks('P001'), self::remaining('P001'), self::sold('P001'), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        self::assertSame('320', self::days($curve->sold));
    }

    public function testWithoutAnyWeekStartedBeforeTheReferenceDateThereIsNoCurve(): void
    {
        $series = new ConsumptionSeries();

        self::assertNull($series->build([], [], Ratio::fromInt(10), new \DateTimeImmutable('2027-01-18')));
        self::assertNull($series->build(['2027-01-18' => Ratio::fromInt(5)], [], Ratio::fromInt(10), new \DateTimeImmutable('2027-01-18')), 'La semaine de la date de référence n’est pas encore consommée.');
    }

    public function testAReferenceDateInTheMiddleOfAWeekEndsTheCurveOnThatDateAndCountsTheWeekAlreadyStarted(): void
    {
        $weeks = ['2027-02-22' => Ratio::fromInt(4), '2027-03-01' => Ratio::fromInt(5)];

        $curve = (new ConsumptionSeries())->build($weeks, ['2027-03-02' => Ratio::fromInt(10)], Ratio::fromInt(12), new \DateTimeImmutable('2027-03-03'));

        self::assertNotNull($curve);
        self::assertSame(['2027-02-22' => '0', '2027-03-01' => '4', '2027-03-03' => '9'], self::series($curve, 'consumed'));
        self::assertSame(['2027-02-22' => null, '2027-03-01' => null, '2027-03-03' => '19'], self::series($curve, 'landing'));
    }

    public function testAZeroRemainingEntryIsAnEntryNotAnAbsence(): void
    {
        $curve = (new ConsumptionSeries())->build(['2027-01-04' => Ratio::fromInt(5)], ['2027-01-11' => Ratio::fromInt(0)], Ratio::fromInt(5), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        self::assertSame('5', self::days($curve->last()->landing));
    }

    public function testASoldBudgetThatIsMissingDoesNotStopTheCurveButTheLineIsAbsent(): void
    {
        $curve = (new ConsumptionSeries())->build(['2027-01-04' => Ratio::fromInt(5)], [], null, new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        self::assertNull($curve->sold);
        self::assertNull($curve->landingExceededSoldSince());
    }

    public function testTheLandingExceedsTheSoldSinceTheFirstDateOfTheRunThatReachesToday(): void
    {
        $curve = (new ConsumptionSeries())->build(self::weeks('P001'), self::remaining('P001'), self::sold('P001'), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        // 320 at 2026-11-30 equals the sold days: "more than" is exclusive; 322 on 2026-12-07 is the first excess.
        self::assertSame('2026-12-07', $curve->landingExceededSoldSince()?->format('Y-m-d'));
    }

    public function testALandingBackUnderTheSoldIsNotAnExcess(): void
    {
        $weeks = ['2027-01-04' => Ratio::fromInt(5), '2027-01-11' => Ratio::fromInt(5)];
        $remaining = ['2027-01-05' => Ratio::fromInt(20), '2027-01-12' => Ratio::fromInt(3)];

        $curve = (new ConsumptionSeries())->build($weeks, $remaining, Ratio::fromInt(15), new \DateTimeImmutable('2027-01-18'));

        self::assertNotNull($curve);
        self::assertNull($curve->landingExceededSoldSince(), 'Atterrissage 25 puis 13 pour 15 vendus : plus d’excès aujourd’hui.');
    }

    public function testAnExcessThatEndedAndCameBackCountsFromItsLatestRun(): void
    {
        $weeks = ['2027-01-04' => Ratio::fromInt(1), '2027-01-11' => Ratio::fromInt(1), '2027-01-18' => Ratio::fromInt(1)];
        $remaining = ['2027-01-05' => Ratio::fromInt(30), '2027-01-12' => Ratio::fromInt(2), '2027-01-19' => Ratio::fromInt(30)];

        $curve = (new ConsumptionSeries())->build($weeks, $remaining, Ratio::fromInt(15), new \DateTimeImmutable('2027-01-25'));

        self::assertNotNull($curve);
        self::assertSame('2027-01-25', $curve->landingExceededSoldSince()?->format('Y-m-d'));
    }

    /** @return array<string, string|null> */
    private static function series(ConsumptionCurve $curve, string $field): array
    {
        $series = [];
        foreach ($curve->points as $point) {
            $value = 'consumed' === $field ? $point->consumed : $point->landing;
            $series[$point->date->format('Y-m-d')] = null === $value ? null : self::days($value);
        }

        return $series;
    }

    private static function days(?Ratio $days): string
    {
        return null === $days ? 'absent' : rtrim(rtrim($days->toDecimal(2), '0'), '.');
    }

    /** @return array<string, array{consomme: float, atterrissage: float}> */
    private static function oracle(): array
    {
        $json = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        $projects = [];
        foreach (\is_array($json['projets'] ?? null) ? $json['projets'] : [] as $id => $figures) {
            self::assertIsArray($figures);
            $projects[(string) $id] = ['consomme' => self::float($figures['consomme'] ?? null), 'atterrissage' => self::float($figures['atterrissage'] ?? null)];
        }

        return $projects;
    }

    private static function float(mixed $value): float
    {
        self::assertIsNumeric($value);

        return (float) $value;
    }

    /** @return array<string, Ratio> days by Monday, summed over people */
    private static function weeks(string $projectId): array
    {
        $weeks = [];
        foreach (self::csv('temps') as $row) {
            if ($row['projet_id'] === $projectId) {
                $weeks[$row['semaine_du']] = ($weeks[$row['semaine_du']] ?? Ratio::fromInt(0))->add(Ratio::fromDecimal($row['jours']));
            }
        }
        ksort($weeks);

        return $weeks;
    }

    /** @return array<string, Ratio> days by entry date, all lots of the date together */
    private static function remaining(string $projectId): array
    {
        $entries = [];
        foreach (self::csv('reste_a_faire') as $row) {
            if ($row['projet_id'] === $projectId) {
                $entries[$row['date_saisie']] = ($entries[$row['date_saisie']] ?? Ratio::fromInt(0))->add(Ratio::fromDecimal($row['jours']));
            }
        }

        return $entries;
    }

    private static function sold(string $projectId): ?Ratio
    {
        foreach (self::csv('projets') as $row) {
            if ($row['id'] === $projectId) {
                return Ratio::fromDecimal($row['jours_vendus']);
            }
        }

        return null;
    }

    /** @return list<array<string, string>> */
    private static function csv(string $table): array
    {
        $lines = file(DatasetFacts::dataPath() . "/$table.csv", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($lines);
        $header = array_map(static fn(?string $h): string => (string) $h, str_getcsv((string) array_shift($lines), ';', '"', ''));

        return array_map(static fn(string $line): array => array_combine($header, array_map(static fn(?string $v): string => (string) $v, str_getcsv($line, ';', '"', ''))), $lines);
    }
}
