<?php

declare(strict_types=1);

namespace App\Tests\Integration\Dataset;

use App\Integration\Dataset\CsvReader;
use PHPUnit\Framework\TestCase;

final class CsvReaderTest extends TestCase
{
    public function testReadsSemicolonSeparatedRowsAndSkipsMalformedOnes(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        self::assertIsString($path);
        file_put_contents($path, "id;nom\nA1;Éléa\nbroken\nA2;Noé\n");

        $rows = iterator_to_array((new CsvReader())->read($path), false);
        unlink($path);

        self::assertSame([['id' => 'A1', 'nom' => 'Éléa'], ['id' => 'A2', 'nom' => 'Noé']], $rows);
    }

    public function testMissingFileIsReportedInFrench(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Fichier introuvable');

        iterator_to_array((new CsvReader())->read('/nonexistent/file.csv'));
    }
}
