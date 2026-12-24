<?php

declare(strict_types=1);

namespace App\Integration\Import;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** The importers by file type: adding a file format means adding a RowImporter, nothing else. */
final readonly class ImporterRegistry
{
    /** @var array<string, RowImporter> */
    private array $byType;

    /** @param iterable<RowImporter> $importers */
    public function __construct(#[AutowireIterator('app.integration.row_importer')] iterable $importers)
    {
        $byType = [];
        foreach ($importers as $importer) {
            $byType[$importer->type()] = $importer;
        }
        $this->byType = $byType;
    }

    public function get(string $type): RowImporter
    {
        return $this->byType[$type] ?? throw new InvalidImportFile(sprintf('Type d\'import inconnu : %s.', $type), 'type');
    }

    /** @return list<string> */
    public function types(): array
    {
        return array_keys($this->byType);
    }
}
