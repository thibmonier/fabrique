<?php

declare(strict_types=1);

namespace App\Projet\Write;

use Doctrine\DBAL\Connection;

final readonly class DbalProjectWriter implements ProjectWriter
{
    public function __construct(private Connection $connection) {}

    public function upsert(ProjectRecord $project): WriteOutcome
    {
        return Upsert::run($this->connection, 'projets', ['id'], [
            'id' => $project->id,
            'nom' => $project->name,
            'client' => $project->client,
            'type' => $project->type,
            'chef_de_projet_id' => $project->projectManagerId,
            'jours_vendus' => $project->soldDays,
            'montant_contrat' => $project->contractAmount,
            'statut' => $project->status,
            'prochain_jalon' => $project->nextMilestone,
            'date_jalon' => $project->milestoneDate->format('Y-m-d'),
        ]);
    }

    public function exists(string $id): bool
    {
        return $this->connection->fetchOne('SELECT 1 FROM projets WHERE id = :id', ['id' => $id]) !== false;
    }
}
