<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * The day the application considers "today", so the fictional dataset can be
 * replayed at a fixed date. Pure PHP: calculation code may depend on it.
 */
final readonly class ReferenceDate
{
    public \DateTimeImmutable $value;

    public function __construct(string $isoDate)
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $isoDate);

        if (false === $date || $date->format('Y-m-d') !== $isoDate) {
            throw new \InvalidArgumentException(sprintf('Date de référence invalide : "%s" (format attendu AAAA-MM-JJ).', $isoDate));
        }

        $this->value = $date;
    }
}
