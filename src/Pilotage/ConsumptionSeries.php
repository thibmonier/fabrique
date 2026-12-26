<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The consumption of a project date by date, for the chart of the project sheet (US-036). It chooses
 * what each date reads, by the conventions of docs/02: the weeks started before the date, and the
 * latest remaining-work entry up to the date, all lots together. The landing itself is
 * ProjectCalculator's rule, called and never rewritten (NFR-010). Pure PHP: no database, no
 * framework, no clock; the reference date is given.
 */
final readonly class ConsumptionSeries
{
    private const WEEK = '+1 week';

    public function __construct(private ProjectCalculator $calculator = new ProjectCalculator()) {}

    /**
     * One point per Monday from the first week consumed, then one on the reference date itself.
     *
     * @param array<string, Ratio> $weeks     days consumed, by Monday (Y-m-d), people together
     * @param array<string, Ratio> $remaining remaining days, by entry date (Y-m-d), lots together
     *
     * @return ?ConsumptionCurve null when no week started before the reference date: there is nothing to draw
     */
    public function build(array $weeks, array $remaining, ?Ratio $sold, \DateTimeImmutable $reference): ?ConsumptionCurve
    {
        $started = array_filter($weeks, static fn(string $week): bool => $week < $reference->format('Y-m-d'), ARRAY_FILTER_USE_KEY);
        if ([] === $started) {
            return null;
        }
        ksort($started);
        ksort($remaining);

        return new ConsumptionCurve(
            array_map(fn(\DateTimeImmutable $date): ConsumptionPoint => $this->point($date, $started, $remaining, $sold), $this->dates(new \DateTimeImmutable((string) array_key_first($started)), $reference)),
            $sold,
        );
    }

    /** @return non-empty-list<\DateTimeImmutable> */
    private function dates(\DateTimeImmutable $first, \DateTimeImmutable $reference): array
    {
        $dates = [];
        for ($date = $first; $date < $reference; $date = $date->modify(self::WEEK)) {
            $dates[] = $date;
        }
        $dates[] = $reference;

        return $dates;
    }

    /**
     * @param array<string, Ratio> $weeks
     * @param array<string, Ratio> $remaining sorted by date
     */
    private function point(\DateTimeImmutable $date, array $weeks, array $remaining, ?Ratio $sold): ConsumptionPoint
    {
        $on = $date->format('Y-m-d');
        $consumed = array_filter($weeks, static fn(string $week): bool => $week < $on, ARRAY_FILTER_USE_KEY);
        $entries = array_filter($remaining, static fn(string $entry): bool => $entry <= $on, ARRAY_FILTER_USE_KEY);
        $facts = new ProjectFacts('', $sold, 0, array_map(static fn(Ratio $days): ConsumedLine => new ConsumedLine($days, null), array_values($consumed)), [] === $entries ? null : $entries[array_key_last($entries)], 0);
        $indicators = $this->calculator->calculate($facts);

        return new ConsumptionPoint($date, $this->sum($consumed), $indicators->landing instanceof Computed ? $indicators->landing->value : null);
    }

    /** @param array<string, Ratio> $days */
    private function sum(array $days): Ratio
    {
        return array_reduce($days, static fn(Ratio $sum, Ratio $d): Ratio => $sum->add($d), Ratio::fromInt(0));
    }
}
