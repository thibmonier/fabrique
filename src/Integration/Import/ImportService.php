<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\CsvDocument;
use App\Integration\Csv\CsvRecord;
use App\Integration\Csv\InvalidRow;
use App\Integration\Csv\RowReader;
use App\Integration\Entity\Import;
use Doctrine\ORM\EntityManagerInterface;

/**
 * FR-024, FR-025, FR-026: imports one file line by line and reports each line.
 *
 * Replaying is safe because the module write interfaces upsert on the uniqueness key of docs/03.
 * A line in error is rejected and listed, the others are imported; nothing is ever deleted.
 */
final readonly class ImportService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ImporterRegistry $importers,
        private ImportHistory $history,
        private AnomalyRecorder $anomalies,
        private IdentifierMatcher $matcher,
    ) {}

    /** @throws InvalidImportFile when the file as a whole cannot be imported */
    public function import(ImportSubmission $submission): Import
    {
        $importer = $this->importers->get($submission->type);
        $document = new CsvDocument($submission->path);
        $this->assertHeaders($importer, $document->headers());

        return $this->entityManager->wrapInTransaction(fn(): Import => $this->run($submission, $importer, $document));
    }

    private function run(ImportSubmission $submission, RowImporter $importer, CsvDocument $document): Import
    {
        $import = new Import($submission->type, $submission->fileName, $submission->submittedAt, $submission->authorId);
        $seen = new SeenRows();

        foreach ($document->records() as $record) {
            $import->countRead();
            $this->importLine($import, $importer, $seen, $record);
        }

        foreach (array_diff($this->history->lastSeenKeys($submission->type), $seen->keys()) as $missing) {
            $import->record(Finding::absent($missing));
        }
        $import->rememberKeys($seen->keys());
        $this->entityManager->persist($import);
        $this->entityManager->flush();

        return $import;
    }

    private function importLine(Import $import, RowImporter $importer, SeenRows $seen, CsvRecord $record): void
    {
        if ($record->problem !== null) {
            $import->record(new Finding(FindingType::InvalidLine, $record->line, null, $record->problem));

            return;
        }

        $key = null;
        try {
            $key = $this->keyOf($importer, $record->cells);
            $seen->register($key, $record->line, $record->cells);
            $import->countWritten($importer->import($this->matched($import, $importer, $record)));
        } catch (UnknownReference $unknown) {
            $this->anomalies->record($import, (string) $key, $unknown);
            $import->record(Finding::ofLine($record->line, $unknown));
        } catch (InvalidRow $invalid) {
            $import->record(Finding::ofLine($record->line, $invalid));
        }
    }

    /**
     * The cells with each reference replaced by the identifier of the referential (docs/03). A match
     * by normalization is recorded, never silent.
     *
     * @return array<string, string>
     * @throws UnknownReference when a reference matches nothing
     */
    private function matched(Import $import, RowImporter $importer, CsvRecord $record): array
    {
        $cells = $record->cells;
        foreach ($importer->references() as $column => $kind) {
            $written = trim($cells[$column] ?? '');
            if ($written === '') {
                continue;
            }
            $known = $this->matcher->match($kind, $cells[$column]) ?? throw new UnknownReference($kind, mb_substr(IdentifierMatcher::normalize($written), 0, 80));
            if ($known !== $cells[$column]) {
                $import->record(Finding::matched($record->line, $kind, $written, $known));
            }
            $cells[$column] = $known;
        }

        return $cells;
    }

    /** @param array<string, string> $cells */
    private function keyOf(RowImporter $importer, array $cells): string
    {
        $row = new RowReader($cells);

        return implode('|', array_map(static fn(string $column): string => $row->text($column, 160), $importer->keyColumns()));
    }

    /** @param list<string> $headers */
    private function assertHeaders(RowImporter $importer, array $headers): void
    {
        if ($headers === []) {
            throw new InvalidImportFile('Le fichier est vide : la première ligne doit contenir les en-têtes.');
        }
        $missing = array_diff($importer->headers(), $headers);
        if ($missing !== []) {
            throw new InvalidImportFile(sprintf('Colonnes manquantes : %s.', implode(', ', $missing)));
        }
    }
}
