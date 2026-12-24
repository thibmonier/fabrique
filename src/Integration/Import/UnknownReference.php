<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\InvalidRow;

/** A line points to an identifier that no module knows: the line is rejected and an anomaly is recorded. */
final class UnknownReference extends InvalidRow
{
    public function __construct(public readonly string $referenceKind, public readonly string $identifier)
    {
        parent::__construct(sprintf('%s inconnu : %s. Anomalie créée, aucun objet créé.', ucfirst($referenceKind), $identifier));
    }
}
