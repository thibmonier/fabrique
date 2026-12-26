<?php

declare(strict_types=1);

namespace App\Projet\RemainingWork;

/** A remaining-work entry refused at the trust boundary. The message is French and fit for the screen and the API (NFR-025). */
final class InvalidRemainingWork extends \DomainException
{
    /** @param string $field the input the message belongs to: "jours" or "lot" */
    public function __construct(string $message, public readonly string $field, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
