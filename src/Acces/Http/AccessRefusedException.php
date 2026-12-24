<?php

declare(strict_types=1);

namespace App\Acces\Http;

use App\Acces\Domain\Decision;

/**
 * Raised when the policy does not allow an operation. One exception for every channel: the
 * listener turns it into a problem document for the API and an error page for the screen.
 */
final class AccessRefusedException extends \RuntimeException
{
    public function __construct(public readonly Decision $decision)
    {
        parent::__construct('Access refused: ' . $decision->name, $decision->httpStatus());
    }
}
