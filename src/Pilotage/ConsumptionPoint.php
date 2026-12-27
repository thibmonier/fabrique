<?php

declare(strict_types=1);

namespace App\Pilotage;

/** One date of the consumption curve: what was consumed by then, and the landing that date implied (null before the first remaining-work entry). */
final readonly class ConsumptionPoint
{
    public function __construct(public \DateTimeImmutable $date, public Ratio $consumed, public ?Ratio $landing) {}
}
