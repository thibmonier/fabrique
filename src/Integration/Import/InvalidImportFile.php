<?php

declare(strict_types=1);

namespace App\Integration\Import;

/** The file as a whole cannot be imported (unknown type, no header, missing columns): nothing is recorded. */
final class InvalidImportFile extends \RuntimeException
{
    /** @param string $field the request field at fault: "fichier" or "type" */
    public function __construct(string $message, public readonly string $field = 'fichier')
    {
        parent::__construct($message);
    }
}
