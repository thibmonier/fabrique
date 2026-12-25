<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\InvalidRow;

/**
 * One anomaly of an import: what kind, how serious, where (a line number, or the key of a line that
 * is missing) and a French message that names the data to correct, not only the line.
 */
final readonly class Finding
{
    public function __construct(
        public FindingType $type,
        public ?int $line,
        public ?string $key,
        public string $message,
    ) {}

    public function level(): FindingLevel
    {
        return $this->type->level();
    }

    public static function ofLine(int $line, InvalidRow $row): self
    {
        $type = match (true) {
            $row instanceof UnknownReference => FindingType::UnknownReference,
            $row instanceof DuplicateRow => $row->exact ? FindingType::ExactDuplicate : FindingType::KeyConflict,
            default => FindingType::InvalidLine,
        };

        return new self($type, $line, null, $row->getMessage());
    }

    public static function absent(string $key): self
    {
        return new self(FindingType::AbsentLine, null, $key, sprintf('La ligne « %s » figurait au précédent import et manque à celui-ci. Elle reste en base : un import ne supprime rien.', $key));
    }

    public static function matched(int $line, string $kind, string $written, string $known): self
    {
        return new self(FindingType::NormalizedIdentifier, $line, null, sprintf('%s « %s » rapproché de %s (espaces et casse ignorés).', ucfirst($kind), $written, $known));
    }
}
