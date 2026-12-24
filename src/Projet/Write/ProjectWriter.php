<?php

declare(strict_types=1);

namespace App\Projet\Write;

/** Write interface of the Projet module: the only way another module creates or updates projects. */
interface ProjectWriter
{
    public function upsert(ProjectRecord $project): WriteOutcome;

    public function exists(string $id): bool;
}
