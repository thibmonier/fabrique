<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Entity\Import;

/**
 * INT-01, TASK-051/052: the anomalies of one import, counted and grouped by type. The screen and
 * the API both read this class, so the two channels cannot report different numbers.
 */
final readonly class AnomalyReport
{
    /** @param list<Finding> $findings in the order the import found them */
    private function __construct(
        public string $reference,
        public string $fileName,
        public string $fileType,
        public array $findings,
    ) {}

    public static function of(Import $import): self
    {
        return new self($import->reference(), $import->fileName, $import->type, $import->findings());
    }

    public function total(): int
    {
        return count($this->findings);
    }

    public function count(FindingLevel $level): int
    {
        return count(array_filter($this->findings, static fn(Finding $f): bool => $f->level() === $level));
    }

    /** @return list<FindingGroup> only the types that occur, in the order of docs/03 */
    public function groups(): array
    {
        $groups = [];
        foreach (FindingType::cases() as $type) {
            $ofType = array_values(array_filter($this->findings, static fn(Finding $f): bool => $f->type === $type));
            if ($ofType !== []) {
                $groups[] = new FindingGroup($type, $ofType);
            }
        }

        return $groups;
    }
}
