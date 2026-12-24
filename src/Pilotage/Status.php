<?php

declare(strict_types=1);

namespace App\Pilotage;

/** Health of a project. The threshold rules that choose it are US-007; this is the vocabulary. */
enum Status: string
{
    case Green = 'vert';
    case Orange = 'orange';
    case Red = 'rouge';
}
