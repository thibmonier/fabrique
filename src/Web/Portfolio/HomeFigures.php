<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The row of indicators of the home page. It carries no curve: the weekly history a sparkline needs
 * exists neither in docs/03 nor in the status history (docs/04, "Écarts connus").
 */
final readonly class HomeFigures
{
    /** @param list<SheetFigure> $figures */
    public function __construct(public array $figures) {}
}
