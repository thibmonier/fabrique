<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** The findings of one type within an import: what the screen titles and the API counts. */
final readonly class FindingGroup
{
    /** @param non-empty-list<Finding> $findings */
    public function __construct(public FindingType $type, public array $findings) {}

    public function count(): int
    {
        return count($this->findings);
    }
}
