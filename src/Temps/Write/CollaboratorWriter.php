<?php

declare(strict_types=1);

namespace App\Temps\Write;

use App\Projet\Write\WriteOutcome;

/** Write interface of the Temps module for people. */
interface CollaboratorWriter
{
    public function upsert(CollaboratorRecord $collaborator): WriteOutcome;

    public function exists(string $id): bool;
}
