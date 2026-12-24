<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** The request itself is wrong (no file, no type, unreadable upload): one message per field. */
final class InvalidUpload extends \RuntimeException
{
    /** @param array<string, string> $violations field => message */
    public function __construct(public readonly array $violations)
    {
        parent::__construct(implode(' ', $violations));
    }
}
