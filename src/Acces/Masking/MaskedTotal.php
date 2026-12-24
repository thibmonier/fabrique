<?php

declare(strict_types=1);

namespace App\Acces\Masking;

/** A cost total, or the reason it is withheld. Never both: a masked total carries no amount. */
final readonly class MaskedTotal
{
    private function __construct(
        public ?int $amountCents,
        public ?string $reason,
    ) {}

    public static function visible(int $amountCents): self
    {
        return new self($amountCents, null);
    }

    public static function masked(string $reason): self
    {
        return new self(null, $reason);
    }

    public function isMasked(): bool
    {
        return null === $this->amountCents;
    }
}
