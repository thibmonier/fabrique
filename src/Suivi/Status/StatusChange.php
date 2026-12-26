<?php

declare(strict_types=1);

namespace App\Suivi\Status;

/** One line of the status history: a project went from one status to another on a day, for these reasons. */
final readonly class StatusChange
{
    /** @param list<array<string, ?string>> $reasons */
    public function __construct(
        public \DateTimeImmutable $on,
        public ?string $previous,
        public string $status,
        public ?string $trigger,
        public array $reasons,
    ) {}
}
