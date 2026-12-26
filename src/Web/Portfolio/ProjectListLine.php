<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Status;

/** A row of the list as the screen writes it: words and formatted figures, no calculation left to do. */
final readonly class ProjectListLine
{
    public function __construct(
        public string $id,
        public string $name,
        public string $client,
        public Status $status,
        public string $statusWord,
        public string $consumedOverSold,
        public string $landing,
        public string $drift,
        /** The colour of the drift follows what it means, from the status criterion, never its sign. */
        public ?Status $driftStatus,
        /** What to do when the drift cannot be calculated; null otherwise. */
        public ?string $driftRequest,
        public string $margin,
        public bool $marginIsLoss,
        public string $milestone,
        public \DateTimeImmutable $milestoneDate,
    ) {}
}
