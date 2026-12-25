<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\InvalidRow;

/** Keys met so far in one file, to tell an exact duplicate from two lines fighting for the same key. */
final class SeenRows
{
    /** @var array<string, array{line: int, cells: array<string, string>}> */
    private array $rows = [];

    /**
     * @param array<string, string> $cells
     * @throws DuplicateRow when the key was already met
     */
    public function register(string $key, int $line, array $cells): void
    {
        $first = $this->rows[$key] ?? null;
        if ($first === null) {
            $this->rows[$key] = ['line' => $line, 'cells' => $cells];

            return;
        }

        $exact = $first['cells'] === $cells;

        throw new DuplicateRow($exact
            ? sprintf('Doublon exact, ligne ignorée (déjà lue ligne %d).', $first['line'])
            : sprintf('Clé « %s » déjà présente ligne %d avec un contenu différent.', $key, $first['line']), $exact);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->rows));
    }
}
