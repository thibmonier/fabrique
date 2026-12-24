<?php

declare(strict_types=1);

namespace App\Pilotage;

/**
 * An exact fraction of integers. docs/02 compares thresholds on the unrounded value and forbids
 * floating point for amounts: 110 / 100 - 1 is 0.10000000000000009 as a float, which would push
 * a drift of exactly 10 % over a "more than 10 %" threshold.
 *
 * shortcut: native int arithmetic, which overflows silently past about 9e18. Amounts in cents and
 * days of the prototype stay many orders of magnitude below; switch to GMP if that ever changes.
 */
final readonly class Ratio
{
    public int $numerator;
    public int $denominator;

    public function __construct(int $numerator, int $denominator)
    {
        if (0 === $denominator) {
            throw new \InvalidArgumentException('Le dénominateur ne peut pas être nul.');
        }
        $divisor = self::gcd(abs($numerator), abs($denominator)) * ($denominator < 0 ? -1 : 1);
        $this->numerator = intdiv($numerator, $divisor);
        $this->denominator = intdiv($denominator, $divisor);
    }

    public static function of(int $numerator, int $denominator): self
    {
        return new self($numerator, $denominator);
    }

    public static function fromInt(int $value): self
    {
        return new self($value, 1);
    }

    /** Parses "12.5", "-0.25" or "214": the format of the CSV files and of NUMERIC columns. */
    public static function fromDecimal(string $text): self
    {
        if (1 !== preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $text, $m)) {
            throw new \InvalidArgumentException(sprintf('Nombre décimal invalide : "%s".', $text));
        }
        $fraction = $m[3] ?? '';
        $value = new self((int) ($m[2] . $fraction), 10 ** strlen($fraction));

        return '-' === $m[1] ? $value->negate() : $value;
    }

    public function add(self $other): self
    {
        return new self($this->numerator * $other->denominator + $other->numerator * $this->denominator, $this->denominator * $other->denominator);
    }

    public function sub(self $other): self
    {
        return $this->add($other->negate());
    }

    public function mul(self $other): self
    {
        return new self($this->numerator * $other->numerator, $this->denominator * $other->denominator);
    }

    /** @throws \DivisionByZeroError callers test for zero first: "not computable" is decided before dividing */
    public function div(self $other): self
    {
        if ($other->isZero()) {
            throw new \DivisionByZeroError('Division par zéro.');
        }

        return new self($this->numerator * $other->denominator, $this->denominator * $other->numerator);
    }

    public function percent(): self
    {
        return $this->mul(self::fromInt(100));
    }

    public function compareTo(self $other): int
    {
        return ($this->numerator * $other->denominator) <=> ($other->numerator * $this->denominator);
    }

    public function equals(self $other): bool
    {
        return 0 === $this->compareTo($other);
    }

    public function isZero(): bool
    {
        return 0 === $this->numerator;
    }

    public function isPositive(): bool
    {
        return $this->numerator > 0;
    }

    /** Display only: rounds half away from zero. Never feed the result back into a calculation. */
    public function toDecimal(int $scale): string
    {
        if ($scale < 0) {
            throw new \InvalidArgumentException('Le nombre de décimales ne peut pas être négatif.');
        }
        $scaled = intdiv(2 * abs($this->numerator) * 10 ** $scale + $this->denominator, 2 * $this->denominator);
        $digits = str_pad((string) $scaled, $scale + 1, '0', STR_PAD_LEFT);
        $text = 0 === $scale ? $digits : substr($digits, 0, -$scale) . '.' . substr($digits, -$scale);

        return ($this->numerator < 0 && 0 !== $scaled ? '-' : '') . $text;
    }

    private function negate(): self
    {
        return new self(-$this->numerator, $this->denominator);
    }

    private static function gcd(int $a, int $b): int
    {
        return 0 === $b ? max($a, 1) : self::gcd($b, $a % $b);
    }
}
