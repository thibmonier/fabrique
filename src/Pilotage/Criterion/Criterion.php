<?php

declare(strict_types=1);

namespace App\Pilotage\Criterion;

use App\Pilotage\CriterionResult;
use App\Pilotage\ProjectIndicators;
use App\Pilotage\StatusFacts;

/** One of the six criteria of docs/02 "Statut d'un projet". */
interface Criterion
{
    public function evaluate(ProjectIndicators $indicators, StatusFacts $facts): CriterionResult;
}
