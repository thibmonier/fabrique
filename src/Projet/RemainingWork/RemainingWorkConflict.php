<?php

declare(strict_types=1);

namespace App\Projet\RemainingWork;

/**
 * Two entries met on the same project, lot and day (US-011, "Saisie concurrente"): the one that
 * arrives second is refused instead of overwriting the first in silence.
 */
final class RemainingWorkConflict extends \RuntimeException
{
    public function __construct(public readonly ?string $currentDays)
    {
        parent::__construct('Ce lot a déjà été saisi pour aujourd\'hui par une autre saisie : rien n\'a été écrasé. Rechargez la valeur enregistrée, puis saisissez à nouveau si elle doit changer.');
    }
}
