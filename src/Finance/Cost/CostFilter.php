<?php

declare(strict_types=1);

namespace App\Finance\Cost;

/** Optional narrowing of a cost total; each criterion left null does not filter. */
final readonly class CostFilter
{
    public function __construct(
        public ?string $site = null,
        public ?string $profile = null,
        public ?string $collaboratorId = null,
        public ?string $projectId = null,
    ) {}
}
