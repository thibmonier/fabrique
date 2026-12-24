<?php

declare(strict_types=1);

namespace App\Projet\Write;

/** A project as an importer hands it over. Amounts and days are decimal strings: no float. */
final readonly class ProjectRecord
{
    public function __construct(
        public string $id,
        public string $name,
        public string $client,
        public string $type,
        public string $projectManagerId,
        public ?string $soldDays,
        public string $contractAmount,
        public string $status,
        public string $nextMilestone,
        public \DateTimeImmutable $milestoneDate,
    ) {}
}
