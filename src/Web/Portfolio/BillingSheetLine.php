<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Status;

/** One instalment as the screen writes it. `lateStatus` colours the delay only for the instalment that triggers the alert. */
final readonly class BillingSheetLine
{
    public function __construct(
        public string $label,
        public \DateTimeImmutable $dueOn,
        public string $amount,
        public InstalmentState $state,
        public ?string $late,
        public ?Status $lateStatus,
    ) {}
}
