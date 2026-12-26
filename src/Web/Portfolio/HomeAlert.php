<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\CriterionKey;
use App\Pilotage\Ratio;
use App\Pilotage\Status;

/**
 * One alert of the home page (FR-016, FR-017): a project that is not green, the rule that makes it
 * so, the value that crossed the threshold, the threshold, and the action that resolves it.
 * `criterion` is null when the status comes from missing data and no rule can be named: the alert
 * then says so instead of showing a bare colour (US-023, "alerte sans règle lisible").
 */
final readonly class HomeAlert
{
    public function __construct(
        public string $projectId,
        public string $projectName,
        public Status $status,
        public string $word,
        public ?CriterionKey $criterion,
        public string $rule,
        public string $finding,
        public ?Ratio $value,
        public ?Ratio $limit,
        public string $thresholdLine,
        public \DateTimeImmutable $since,
        public string $actionLabel,
        public string $actionPath,
    ) {}
}
