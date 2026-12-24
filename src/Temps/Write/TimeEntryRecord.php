<?php

declare(strict_types=1);

namespace App\Temps\Write;

/** Days of one person on one project for the week starting on `weekStart` (a Monday). */
final readonly class TimeEntryRecord
{
    public function __construct(
        public string $id,
        public string $collaboratorId,
        public string $projectId,
        public \DateTimeImmutable $weekStart,
        public string $days,
        public bool $validated,
    ) {}
}
