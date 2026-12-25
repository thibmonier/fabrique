<?php

declare(strict_types=1);

namespace App\Suivi\Status;

/** Write interface of the Suivi module: the only way another module records a status (docs/03, "Historique des statuts"). */
interface StatusHistoryWriter
{
    /**
     * Adds a line when the status of the project differs from its last recorded one, and only then.
     *
     * @return bool true when a line was added
     */
    public function record(StatusSnapshot $snapshot, \DateTimeImmutable $on): bool;
}
