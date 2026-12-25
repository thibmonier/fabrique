<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The drift criterion of docs/02: orange past 5 %, red past 10 %.
 *
 * One of the six criteria the project's health is made of (US-007). It lives here, and not in a
 * template, so the screen, the API and the future health share one rule rather than three copies.
 *
 * shortcut: the thresholds are written here, where docs/02 asks for parameters. Move them to the
 * configuration when US-007 brings the five other criteria, which need the same treatment.
 */
final class DriftThreshold
{
    private const ORANGE_PERCENT = 5;
    private const RED_PERCENT = 10;

    /** A drift below zero means consuming less than sold: good news, never an alert. */
    public static function of(Ratio $driftPercent): Status
    {
        if ($driftPercent->compareTo(Ratio::fromInt(self::RED_PERCENT)) > 0) {
            return Status::Red;
        }

        if ($driftPercent->compareTo(Ratio::fromInt(self::ORANGE_PERCENT)) > 0) {
            return Status::Orange;
        }

        return Status::Green;
    }
}
