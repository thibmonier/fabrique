<?php

declare(strict_types=1);

namespace App\Pilotage;

/** Health of a project, declared from the mildest to the most severe: the order is the severity. */
enum Status: string
{
    case Green = 'vert';
    case Orange = 'orange';
    case Red = 'rouge';

    /** 0 for green, 1 for orange, 2 for red: the position of the case, which is its severity. */
    public function severity(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
