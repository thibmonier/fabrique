<?php

declare(strict_types=1);

namespace App\Temps\Write;

use App\Projet\Write\WriteOutcome;

/** Write interface of the Temps module for time entries. */
interface TimeEntryWriter
{
    public function upsert(TimeEntryRecord $entry): WriteOutcome;
}
