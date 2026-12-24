<?php

declare(strict_types=1);

namespace App\Projet\Write;

/**
 * What a module write interface did with a record keyed by its uniqueness key.
 *
 * shortcut: lives in Projet because Shared is frozen for US-003 and Projet is the root of the
 * dependency chain (Temps and Integration both depend on it); move it to Shared when it opens.
 */
enum WriteOutcome
{
    case Created;
    case Updated;
}
