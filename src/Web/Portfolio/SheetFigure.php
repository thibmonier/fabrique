<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/** One of the four figures of the project sheet, ready to display. A null value is a missing figure, never a zero. */
final readonly class SheetFigure
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $value,
        public string $hint,
        public ?string $badge = null,
    ) {}
}
