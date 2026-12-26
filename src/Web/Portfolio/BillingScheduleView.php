<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\BillingBalance;
use App\Pilotage\CriterionResult;
use App\Pilotage\Indicator;

/**
 * The billing schedule of one project: its instalments, what it has invoiced, what is left to
 * invoice on the produced revenue (or invoiced in advance) and the alert of a late instalment.
 * The screen and the API both read it, so they cannot tell two stories (US-012, NFR-010). It
 * calculates nothing: the balance and the alert come from Pilotage.
 */
final readonly class BillingScheduleView
{
    /**
     * @param list<BillingLine> $lines in the order of their due dates
     * @param ?CriterionResult $alert the "échéance non facturée" criterion when it is orange or red, else null
     */
    public function __construct(
        public string $projectId,
        public string $projectName,
        public string $client,
        public array $lines,
        public int $invoicedCents,
        public Indicator $producedRevenue,
        public BillingBalance $balance,
        public ?CriterionResult $alert,
    ) {}
}
