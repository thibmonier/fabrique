<?php

declare(strict_types=1);

namespace App\Temps\Write;

use App\Projet\Write\Upsert;
use App\Projet\Write\WriteOutcome;
use Doctrine\DBAL\Connection;

final readonly class DbalTimeEntryWriter implements TimeEntryWriter
{
    public function __construct(private Connection $connection) {}

    public function upsert(TimeEntryRecord $entry): WriteOutcome
    {
        return Upsert::run($this->connection, 'temps', ['id'], [
            'id' => $entry->id,
            'collaborateur_id' => $entry->collaboratorId,
            'projet_id' => $entry->projectId,
            'semaine_du' => $entry->weekStart->format('Y-m-d'),
            'jours' => $entry->days,
            'valide' => $entry->validated ? 'true' : 'false',
        ]);
    }
}
