<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Acces\Masking\MaskedTotal;

final readonly class CostTotalResult
{
    public function __construct(public MaskedTotal $total, public float $days) {}
}
