<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\RowReader;
use App\Projet\Write\ProjectWriter;
use App\Projet\Write\WriteOutcome;
use App\Temps\Write\CollaboratorWriter;
use App\Temps\Write\TimeEntryRecord;
use App\Temps\Write\TimeEntryWriter;

/** temps.csv: the days of one person on one project for one week, key `id`. */
final readonly class TimeEntriesImporter implements RowImporter
{
    public function __construct(
        private TimeEntryWriter $entries,
        private CollaboratorWriter $collaborators,
        private ProjectWriter $projects,
    ) {}

    public function type(): string
    {
        return 'temps';
    }

    public function headers(): array
    {
        return ['id', 'collaborateur_id', 'projet_id', 'semaine_du', 'jours', 'valide'];
    }

    public function keyColumns(): array
    {
        return ['id'];
    }

    public function import(array $cells): WriteOutcome
    {
        $row = new RowReader($cells);
        $record = new TimeEntryRecord(
            $row->text('id', 16),
            $row->text('collaborateur_id', 8),
            $row->text('projet_id', 8),
            $row->monday('semaine_du'),
            $row->decimal('jours', 4),
            $row->flag('valide'),
        );
        $this->assertKnown($record);

        return $this->entries->upsert($record);
    }

    private function assertKnown(TimeEntryRecord $record): void
    {
        if (!$this->projects->exists($record->projectId)) {
            throw new UnknownReference('projet', $record->projectId);
        }
        if (!$this->collaborators->exists($record->collaboratorId)) {
            throw new UnknownReference('collaborateur', $record->collaboratorId);
        }
    }
}
