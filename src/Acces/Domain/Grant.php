<?php

declare(strict_types=1);

namespace App\Acces\Domain;

/** How far a role may exercise an action: not at all, on its own projects, or on all of them. */
enum Grant
{
    case None;
    case Own;
    case All;
}
