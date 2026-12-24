<?php

declare(strict_types=1);

namespace App\Integration\Csv;

/** One data line of a file: its number (the header is line 1) and either its cells or what is wrong with it. */
final readonly class CsvRecord
{
    /** @param array<string, string> $cells */
    private function __construct(
        public int $line,
        public array $cells,
        public ?string $problem,
    ) {}

    /** @param array<string, string> $cells */
    public static function valid(int $line, array $cells): self
    {
        return new self($line, $cells, null);
    }

    public static function malformed(int $line, string $problem): self
    {
        return new self($line, [], $problem);
    }
}
