<?php

declare(strict_types=1);

namespace App\Temps\Write;

use App\Projet\Write\Upsert;
use App\Projet\Write\WriteOutcome;
use Doctrine\DBAL\Connection;

final readonly class DbalCollaboratorWriter implements CollaboratorWriter
{
    public function __construct(private Connection $connection) {}

    public function upsert(CollaboratorRecord $collaborator): WriteOutcome
    {
        return Upsert::run($this->connection, 'collaborateurs', ['id'], [
            'id' => $collaborator->id,
            'nom' => $collaborator->name,
            'profil' => $collaborator->profile,
            'site' => $collaborator->site,
            'facturable' => $collaborator->billable ? 'true' : 'false',
            'jours_par_semaine' => $collaborator->daysPerWeek,
        ]);
    }

    public function exists(string $id): bool
    {
        return $this->connection->fetchOne('SELECT 1 FROM collaborateurs WHERE id = :id', ['id' => $id]) !== false;
    }
}
