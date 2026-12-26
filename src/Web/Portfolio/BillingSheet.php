<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

/**
 * The billing schedule of a project, worded for the screen. `remaining` and `advance` are null when
 * they do not apply (an advance is not a negative remainder); `notComputable` says why the produced
 * revenue is missing, when it is.
 */
final readonly class BillingSheet
{
    /** @param list<BillingSheetLine> $lines */
    public function __construct(
        public string $projectId,
        public string $projectName,
        public string $client,
        public array $lines,
        public string $invoiced,
        public string $produced,
        public ?string $remaining,
        public ?string $advance,
        public ?string $notComputable,
        public ?SheetReason $alert,
    ) {}
}
