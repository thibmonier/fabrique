<?php

declare(strict_types=1);

namespace App\Pilotage;

/** An indicator that could be calculated. The unit depends on the indicator: days, cents or a fraction. */
final readonly class Computed implements Indicator
{
    public function __construct(public Ratio $value) {}

    public function reason(): null
    {
        return null;
    }
}
