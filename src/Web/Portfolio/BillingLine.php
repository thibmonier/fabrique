<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** One instalment of a schedule. `daysLate` is set when it is still to invoice and its date has passed. */
final readonly class BillingLine
{
    public function __construct(
        public string $label,
        public \DateTimeImmutable $dueOn,
        public int $cents,
        public InstalmentState $state,
        public ?int $daysLate,
    ) {}
}
