<?php

declare(strict_types=1);

namespace App\Pilotage;

/** An indicator that cannot be calculated from the data at hand. Never a zero: a zero would be a wrong figure. */
final readonly class NotComputable implements Indicator
{
    public function __construct(public Reason $reason) {}

    public function reason(): Reason
    {
        return $this->reason;
    }
}
