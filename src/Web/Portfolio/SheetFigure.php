<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Status;

/** One of the four figures of the project sheet, ready to display. A null value is a missing figure, never a zero. */
final readonly class SheetFigure
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $value,
        public string $hint,
        public ?string $badge = null,
        /** The status the badge signals, so the view picks a colour instead of deciding one. */
        public ?Status $badgeStatus = null,
        /** Spoken before the badge, for who does not see what it is the badge of. */
        public ?string $badgeCaption = null,
        /** A negative result: red, with its sign written and a word beside it (docs/04). */
        public bool $loss = false,
        public ?MarginCalculation $calculation = null,
    ) {}
}
