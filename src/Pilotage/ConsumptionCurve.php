<?php

declare(strict_types=1);

namespace App\Pilotage;

/** The consumption of a project over time against what was sold. */
final readonly class ConsumptionCurve
{
    /** @param non-empty-list<ConsumptionPoint> $points */
    public function __construct(public array $points, public ?Ratio $sold) {}

    public function last(): ConsumptionPoint
    {
        return $this->points[array_key_last($this->points)];
    }

    /**
     * The first date of the run, ending today, where the landing is above the sold days ("more than":
     * equal is not an excess, docs/02). Null when it is not above them today, or no budget is known.
     */
    public function landingExceededSoldSince(): ?\DateTimeImmutable
    {
        $since = null;
        foreach (array_reverse($this->points) as $point) {
            if (!$this->exceeds($point)) {
                break;
            }
            $since = $point->date;
        }

        return $since;
    }

    private function exceeds(ConsumptionPoint $point): bool
    {
        return null !== $this->sold && null !== $point->landing && $point->landing->compareTo($this->sold) > 0;
    }
}
