<?php

declare(strict_types=1);

namespace App\Pilotage;

/** One profile's need for a project and a week, against the days assigned to people of that profile. */
final readonly class ProfileCoverage
{
    public function __construct(public string $profile, public Ratio $needed, public Ratio $assigned) {}

    /** The part of the need nobody covers; never negative: a surplus is not a credit (docs/02). */
    public function uncovered(): Ratio
    {
        $gap = $this->needed->sub($this->assigned);

        return $gap->isPositive() ? $gap : Ratio::fromInt(0);
    }
}
