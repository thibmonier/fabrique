<?php

declare(strict_types=1);

namespace App\Integration\Csv;

/**
 * Typed access to the cells of one line. Every failure is an InvalidRow whose message names the
 * column: an invalid value is a rejected line, never an unhandled exception (ADR-04).
 */
final readonly class RowReader
{
    /** @param array<string, string> $cells */
    public function __construct(private array $cells) {}

    public function text(string $column, int $maxLength): string
    {
        $value = trim($this->cells[$column] ?? '');
        if ($value === '') {
            throw new InvalidRow(sprintf('Colonne « %s » : valeur obligatoire.', $column));
        }
        if (mb_strlen($value) > $maxLength) {
            throw new InvalidRow(sprintf('Colonne « %s » : %d caractères au plus.', $column, $maxLength));
        }

        return $value;
    }

    public function date(string $column): \DateTimeImmutable
    {
        $value = $this->text($column, 10);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidRow(sprintf('Colonne « %s » : date invalide « %s » (AAAA-MM-JJ attendu).', $column, $value));
        }

        return $date;
    }

    public function monday(string $column): \DateTimeImmutable
    {
        $date = $this->date($column);
        if ($date->format('N') !== '1') {
            throw new InvalidRow(sprintf('Colonne « %s » : %s n\'est pas un lundi (la semaine se désigne par son lundi).', $column, $date->format('Y-m-d')));
        }

        return $date;
    }

    /** @param int $maxIntegerDigits what the database column can hold */
    public function decimal(string $column, int $maxIntegerDigits): string
    {
        return $this->parseDecimal($column, $this->text($column, 30), $maxIntegerDigits);
    }

    public function optionalDecimal(string $column, int $maxIntegerDigits): ?string
    {
        $value = trim($this->cells[$column] ?? '');

        return $value === '' ? null : $this->parseDecimal($column, $value, $maxIntegerDigits);
    }

    public function flag(string $column): bool
    {
        $value = $this->text($column, 10);

        return match ($value) {
            'oui' => true,
            'non' => false,
            default => throw new InvalidRow(sprintf('Colonne « %s » : « oui » ou « non » attendu, « %s » reçu.', $column, $value)),
        };
    }

    private function parseDecimal(string $column, string $value, int $maxIntegerDigits): string
    {
        if (preg_match('/^-?(\d+)(\.\d{1,2})?$/', $value, $parts) !== 1) {
            throw new InvalidRow(sprintf('Colonne « %s » : nombre invalide « %s » (décimale avec un point attendue).', $column, $value));
        }
        if ($value[0] === '-') {
            throw new InvalidRow(sprintf('Colonne « %s » : la valeur ne peut pas être négative.', $column));
        }
        if (strlen(ltrim($parts[1], '0')) > $maxIntegerDigits) {
            throw new InvalidRow(sprintf('Colonne « %s » : valeur trop grande.', $column));
        }

        return $value;
    }
}
