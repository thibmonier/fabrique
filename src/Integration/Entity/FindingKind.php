<?php

declare(strict_types=1);

namespace App\Integration\Entity;

enum FindingKind: string
{
    case Rejection = 'rejection';
    case Absence = 'absence';
}
