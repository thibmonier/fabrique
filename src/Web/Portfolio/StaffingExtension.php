<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Days written as the rest of the screens write them (« 5,5 », « 16 »). It formats; it calculates nothing. */
final class StaffingExtension extends AbstractExtension
{
    /** @return list<TwigFilter> */
    public function getFilters(): array
    {
        return [new TwigFilter('days', NumberFormat::days(...))];
    }
}
