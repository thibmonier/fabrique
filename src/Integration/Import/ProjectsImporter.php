<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\RowReader;
use App\Projet\Write\ProjectRecord;
use App\Projet\Write\ProjectWriter;
use App\Projet\Write\WriteOutcome;

/** projets.csv: one project per line, key `id`. Sold days may be empty (docs/02: "non calculable"). */
final readonly class ProjectsImporter implements RowImporter
{
    public function __construct(private ProjectWriter $writer) {}

    public function type(): string
    {
        return 'projets';
    }

    public function headers(): array
    {
        return ['id', 'nom', 'client', 'type', 'chef_de_projet_id', 'jours_vendus', 'montant_contrat', 'statut', 'prochain_jalon', 'date_jalon'];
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

        return $this->writer->upsert(new ProjectRecord(
            $row->text('id', 8),
            $row->text('nom', 160),
            $row->text('client', 160),
            $row->text('type', 30),
            $row->text('chef_de_projet_id', 8),
            $row->optionalDecimal('jours_vendus', 6),
            $row->decimal('montant_contrat', 10),
            $row->text('statut', 30),
            $row->text('prochain_jalon', 160),
            $row->date('date_jalon'),
        ));
    }
}
