<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The staffing rules of docs/02: the eight-week horizon and the uncovered need, "Σ par projet,
 * semaine et profil de (besoin − affecté), si positif". Pure PHP: the rows reach it as plain
 * values, the screen and the API both call it (PRJ-08, FR-006).
 *
 * Firm and provisional days both count as assigned: a provisional assignment is a person planned on
 * the need, and the screen tells them apart without changing the gap. Days are Ratio, so quarter
 * days add up exactly.
 */
final readonly class Staffing
{
    public const int HORIZON_WEEKS = 8;

    /**
     * The Mondays of the weeks shown, from the week of the reference date. The date is given, never
     * read from the clock: the same date always gives the same weeks (rule 07).
     *
     * @return non-empty-list<\DateTimeImmutable>
     */
    public function weeks(\DateTimeImmutable $reference): array
    {
        $monday = $reference->modify('monday this week')->setTime(0, 0);

        $weeks = [$monday];
        for ($week = 1; $week < self::HORIZON_WEEKS; ++$week) {
            $weeks[] = $monday->modify(sprintf('+%d weeks', $week));
        }

        return $weeks;
    }

    /**
     * Only the profiles somebody needs: days assigned to a profile nobody asked for are not a need,
     * and they cover no other profile's gap.
     *
     * @param array<string, Ratio> $needed   days needed, by profile
     * @param array<string, Ratio> $assigned days assigned to people of the profile, by profile
     *
     * @return list<ProfileCoverage>
     */
    public function coverage(array $needed, array $assigned): array
    {
        $lines = [];
        foreach ($needed as $profile => $days) {
            $lines[] = new ProfileCoverage($profile, $days, $assigned[$profile] ?? Ratio::fromInt(0));
        }

        return $lines;
    }

    /** @param list<ProfileCoverage> $coverage */
    public function uncovered(array $coverage): Ratio
    {
        return array_reduce($coverage, static fn(Ratio $sum, ProfileCoverage $line): Ratio => $sum->add($line->uncovered()), Ratio::fromInt(0));
    }
}
