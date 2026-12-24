<?php

declare(strict_types=1);

namespace App\Integration\Csv;

/**
 * Reads the common CSV format of docs/03-donnees.md (ADR-04): UTF-8, ";" separator, header line.
 *
 * Unlike the dataset CsvReader, which silently skips short lines, this reader numbers every
 * line and reports the malformed ones so that they end up in the import report (FR-026).
 *
 * shortcut: the line number counts records, so a quoted cell spanning several physical lines
 * shifts the numbers after it; improve when a real export contains such cells.
 */
final class CsvDocument
{
    /** @var resource|null */
    private $handle;

    /** @var list<string>|null */
    private ?array $headers = null;

    public function __construct(private readonly string $path) {}

    /** @return list<string> empty when the file has no header line */
    public function headers(): array
    {
        if ($this->headers !== null) {
            return $this->headers;
        }

        $line = fgetcsv($this->open(), null, ';', '"', '');
        if ($line === false || $line === [null]) {
            return $this->headers = [];
        }

        $headers = array_map(strval(...), $line);
        $headers[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

        return $this->headers = array_map(trim(...), $headers);
    }

    /** @return \Generator<int, CsvRecord> keyed by line number; blank lines are skipped */
    public function records(): \Generator
    {
        $headers = $this->headers();
        for ($number = 2; ($line = fgetcsv($this->open(), null, ';', '"', '')) !== false; ++$number) {
            if ($line === [null]) {
                continue;
            }
            yield $number => $this->record($number, $headers, array_map(strval(...), $line));
        }
        $this->close();
    }

    /**
     * @param list<string> $headers
     * @param list<string> $cells
     */
    private function record(int $number, array $headers, array $cells): CsvRecord
    {
        if (!mb_check_encoding(implode(';', $cells), 'UTF-8')) {
            return CsvRecord::malformed($number, 'Encodage invalide : UTF-8 attendu.');
        }
        if (count($cells) !== count($headers)) {
            return CsvRecord::malformed($number, sprintf('Nombre de colonnes incorrect : %d attendues, %d reçues.', count($headers), count($cells)));
        }

        return CsvRecord::valid($number, array_combine($headers, $cells));
    }

    /** @return resource */
    private function open()
    {
        if ($this->handle !== null) {
            return $this->handle;
        }
        $handle = is_readable($this->path) ? fopen($this->path, 'r') : false;
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Fichier illisible : %s', $this->path));
        }

        return $this->handle = $handle;
    }

    private function close(): void
    {
        if ($this->handle !== null) {
            fclose($this->handle);
            $this->handle = null;
        }
    }
}
