<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Projet\RemainingWork\RemainingWorkEntry;

/** What a saved entry answers: the entry as stored, and the project's health recalculated from it. */
final readonly class RemainingWorkReceipt
{
    public function __construct(public RemainingWorkEntry $entry, public ProjectHealth $health) {}
}
