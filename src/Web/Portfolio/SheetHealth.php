<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Status;

/** The status pastille of the project sheet and the reasons behind it, ready to display. */
final readonly class SheetHealth
{
    /**
     * @param string $word           the word that names the status, so that it never relies on its colour alone (docs/04)
     * @param string $since          the day the project took this status, dd/mm/yyyy
     * @param list<SheetReason> $reasons    criteria that set the status, the most severe first
     * @param list<SheetReason> $reminders  criteria past a threshold that leave the health alone
     * @param list<SheetReason> $unknown    criteria that could not be evaluated, with the correction to make
     */
    public function __construct(
        public Status $status,
        public string $word,
        public string $since,
        public array $reasons,
        public array $reminders,
        public array $unknown,
    ) {}
}
