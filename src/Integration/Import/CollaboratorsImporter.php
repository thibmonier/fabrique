<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\RowReader;
use App\Projet\Write\WriteOutcome;
use App\Temps\Write\CollaboratorRecord;
use App\Temps\Write\CollaboratorWriter;

/** collaborateurs.csv: one person per line, key `id`. */
final readonly class CollaboratorsImporter implements RowImporter
{
    public function __construct(private CollaboratorWriter $writer) {}

    public function type(): string
    {
        return 'collaborateurs';
    }

    public function headers(): array
    {
        return ['id', 'nom', 'profil', 'site', 'facturable', 'jours_par_semaine'];
    }

    public function keyColumns(): array
    {
        return ['id'];
    }

    public function references(): array
    {
        return [];
    }

    public function import(array $cells): WriteOutcome
    {
        $row = new RowReader($cells);

        return $this->writer->upsert(new CollaboratorRecord(
            $row->text('id', 8),
            $row->text('nom', 120),
            $row->text('profil', 60),
            $row->text('site', 60),
            $row->flag('facturable'),
            $row->decimal('jours_par_semaine', 3),
        ));
    }
}
