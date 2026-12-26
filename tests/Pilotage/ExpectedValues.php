<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

/**
 * A node of data/resultats_attendus.json read with its types checked: a test asks for a string, a
 * number or a child, and a missing or mistyped expectation is an error, never a silent default.
 */
final readonly class ExpectedValues
{
    /** @param array<array-key, mixed> $data */
    public function __construct(private array $data) {}

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;

        return \is_string($value) ? $value : throw new \UnexpectedValueException("Attendu : texte à « $key ».");
    }

    public function float(string $key): float
    {
        $value = $this->data[$key] ?? null;

        return \is_int($value) || \is_float($value) ? (float) $value : throw new \UnexpectedValueException("Attendu : nombre à « $key ».");
    }

    /** The number as the database holds it: two decimals. */
    public function decimal(string $key): string
    {
        return number_format($this->float($key), 2, '.', '');
    }

    /** The number as the sheet writes it: a decimal comma, no trailing zero. */
    public function days(string $key): string
    {
        return rtrim(rtrim(number_format($this->float($key), 2, ',', "\u{202F}"), '0'), ',');
    }

    public function child(string $key): self
    {
        $value = $this->data[$key] ?? null;

        return \is_array($value) ? new self($value) : throw new \UnexpectedValueException("Attendu : section à « $key ».");
    }

    /** @return list<self> */
    public function children(string $key): array
    {
        $value = $this->data[$key] ?? null;
        if (!\is_array($value)) {
            throw new \UnexpectedValueException("Attendu : liste à « $key ».");
        }

        return array_values(array_map(static fn(mixed $item): self => \is_array($item) ? new self($item) : throw new \UnexpectedValueException("Attendu : section dans « $key »."), $value));
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->data));
    }
}
