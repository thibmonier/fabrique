<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Status;

/** One line of "why this status": the criterion, the sentence that explains it, and its status when it has one. */
final readonly class SheetReason
{
    public function __construct(public string $criterion, public string $label, public string $text, public ?Status $status) {}
}
