<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The calculation behind a margin figure: the formula of docs/02 in words, and the terms that fill it.
 * When the costs are withheld from the viewer, `maskedReason` says why and no cost is in `terms`.
 */
final readonly class MarginCalculation
{
    /** @param list<MarginTerm> $terms */
    public function __construct(public string $formula, public array $terms, public ?string $maskedReason = null) {}
}
