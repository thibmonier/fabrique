<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** A line of the "to complete" block: a request to the project manager, or a note when only waiting helps. */
final readonly class SheetNotice
{
    public function __construct(public string $text, public bool $requiresAction) {}
}
