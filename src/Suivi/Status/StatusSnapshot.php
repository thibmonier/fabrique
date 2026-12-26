<?php

declare(strict_types=1);

namespace App\Suivi\Status;

/**
 * A calculated status as plain values. Suivi may not depend on Pilotage (docs/05, "Modules"), so
 * the caller translates what Pilotage decided into this structure.
 */
final readonly class StatusSnapshot
{
    /**
     * @param string $status     vert, orange or rouge
     * @param ?string $trigger   key of the criterion that sets the status; null when none does
     * @param list<array<string, ?string>> $reasons every criterion crossed or not evaluable: critere, statut, valeur, seuil, unite, motif
     */
    public function __construct(public string $projectId, public string $status, public ?string $trigger, public array $reasons) {}
}
