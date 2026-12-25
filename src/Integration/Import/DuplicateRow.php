<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Csv\InvalidRow;

/** A key met twice in one file: `exact` when the two lines are identical (ignored), otherwise a conflict (rejected). */
final class DuplicateRow extends InvalidRow
{
    public function __construct(string $message, public readonly bool $exact)
    {
        parent::__construct($message);
    }
}
