<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * One calculated figure: either a value or a "not computable" state with its reason. The state is
 * a normal result that travels to the screen and the API, never an exception (docs/02, edge cases).
 */
interface Indicator
{
    /** Null when the indicator was calculated. */
    public function reason(): ?Reason;
}
