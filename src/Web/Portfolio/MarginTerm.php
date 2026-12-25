<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** One line of a margin calculation: a named term and its formatted amount. */
final readonly class MarginTerm
{
    public function __construct(public string $key, public string $label, public string $value) {}
}
