<?php

declare(strict_types=1);

namespace App\Integration\Dataset;

/** Reads a dataset CSV file (UTF-8, ";" separator, header line) as associative rows. */
final class CsvReader
{
    /** @return \Generator<int, array<string, string>> */
    public function read(string $path): \Generator
    {
        $handle = is_readable($path) ? fopen($path, 'r') : false;
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Fichier introuvable : %s', $path));
        }

        try {
            $header = fgetcsv($handle, null, ';', '"', '');
            while (($line = fgetcsv($handle, null, ';', '"', '')) !== false) {
                if ($header !== false && count($line) === count($header)) {
                    yield array_combine(array_map(strval(...), $header), array_map(strval(...), $line));
                }
            }
        } finally {
            fclose($handle);
        }
    }
}
