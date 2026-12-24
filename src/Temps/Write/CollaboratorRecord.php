<?php

declare(strict_types=1);

namespace App\Temps\Write;

final readonly class CollaboratorRecord
{
    public function __construct(
        public string $id,
        public string $name,
        public string $profile,
        public string $site,
        public bool $billable,
        public string $daysPerWeek,
    ) {}
}
