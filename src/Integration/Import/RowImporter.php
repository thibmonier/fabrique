<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Projet\Write\WriteOutcome;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Imports the lines of one kind of file (docs/03) through the write interfaces of the modules concerned. */
#[AutoconfigureTag('app.integration.row_importer')]
interface RowImporter
{
    /** Value of the "type" field of an import, e.g. "temps". */
    public function type(): string;

    /** @return list<string> columns the file must contain */
    public function headers(): array;

    /** @return list<string> columns forming the uniqueness key of docs/03 */
    public function keyColumns(): array;

    /**
     * Columns that point to another object, with its kind ("projet", "collaborateur"): the service
     * matches them with the referential (IdentifierMatcher) before the line is written.
     *
     * @return array<string, string>
     */
    public function references(): array;

    /**
     * @param array<string, string> $cells
     * @throws \App\Integration\Csv\InvalidRow when the line is invalid
     */
    public function import(array $cells): WriteOutcome;
}
