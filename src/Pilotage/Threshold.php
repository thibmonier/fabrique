<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * The orange and red limits of one criterion, passed in as a parameter: docs/02 forbids writing
 * them in the code. "More than" limits are exclusive (a drift of exactly 10 % is orange); the
 * weekly report is the one criterion whose limits are reached ("1 semaine", "2 semaines").
 */
final readonly class Threshold
{
    private function __construct(public Ratio $orange, public Ratio $red, private bool $inclusive)
    {
        if ($red->compareTo($orange) <= 0) {
            throw new \InvalidArgumentException('Le seuil rouge doit être strictement supérieur au seuil orange.');
        }
    }

    public static function moreThan(int $orange, int $red): self
    {
        return new self(Ratio::fromInt($orange), Ratio::fromInt($red), false);
    }

    public static function atLeast(int $orange, int $red): self
    {
        return new self(Ratio::fromInt($orange), Ratio::fromInt($red), true);
    }

    public function statusOf(Ratio $value): Status
    {
        return match (true) {
            $this->reaches($value, $this->red) => Status::Red,
            $this->reaches($value, $this->orange) => Status::Orange,
            default => Status::Green,
        };
    }

    /** The limit a status stands for: what the value crossed to earn it. */
    public function limitOf(Status $status): Ratio
    {
        return Status::Red === $status ? $this->red : $this->orange;
    }

    private function reaches(Ratio $value, Ratio $limit): bool
    {
        $order = $value->compareTo($limit);

        return $this->inclusive ? $order >= 0 : $order > 0;
    }
}
