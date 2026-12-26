<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\BillingBalance;
use App\Pilotage\CriterionKey;
use App\Projet\Repository\ProjectSummary;
use App\Shared\ReferenceDate;
use Doctrine\DBAL\Connection;

/**
 * Assembles the billing schedule of a project. The right to read it is checked first, by the same
 * service as the project sheet, so the rows are never read for a project that is not the caller's;
 * the figures and the alert are those Pilotage calculates for the status, not rewritten here.
 *
 * shortcut: reads the `echeances` table directly, as ProjectFactsRepository does; give the Finance
 * module a read interface when a second module needs the instalments.
 */
final readonly class BillingScheduleRepository
{
    private const INSTALMENTS = 'SELECT libelle, date_prevue, ROUND(montant * 100) AS cents, etat FROM echeances WHERE projet_id = ? ORDER BY date_prevue, libelle';

    public function __construct(
        private PortfolioService $portfolio,
        private ProjectStatusService $statuses,
        private ProjectFactsRepository $facts,
        private Connection $connection,
        private ReferenceDate $referenceDate,
    ) {}

    public function forProject(string $projectId): BillingScheduleView
    {
        return $this->build($this->portfolio->project($projectId));
    }

    /** @return list<BillingScheduleView> the schedules of the projects the caller may see, in the order of the portfolio */
    public function visible(): array
    {
        return array_map($this->build(...), $this->portfolio->visibleProjects()->projects);
    }

    private function build(ProjectSummary $project): BillingScheduleView
    {
        $health = $this->statuses->forProject($project->id);
        $alert = $health->status->result(CriterionKey::UnbilledMilestone);

        return new BillingScheduleView(
            $project->id,
            $project->nom,
            $project->client,
            $this->lines($project->id),
            $health->indicators->invoicedCents,
            $health->indicators->producedRevenue,
            BillingBalance::of($health->indicators->producedRevenue, $health->indicators->invoicedCents),
            $alert->triggered() ? $alert : null,
        );
    }

    /** @return list<BillingLine> */
    private function lines(string $projectId): array
    {
        $today = $this->referenceDate->value;
        $facts = $this->facts->statusFacts($projectId, $today);

        return array_map(function (array $row) use ($facts): BillingLine {
            $dueOn = new \DateTimeImmutable($this->text($row['date_prevue']));
            $state = InstalmentState::from($this->text($row['etat']));
            $late = $facts->daysSince($dueOn);

            return new BillingLine($this->text($row['libelle']), $dueOn, (int) $this->text($row['cents']), $state, InstalmentState::ToInvoice === $state && $late > 0 ? $late : null);
        }, $this->connection->fetchAllAssociative(self::INSTALMENTS, [$projectId]));
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : throw new \UnexpectedValueException('Valeur de colonne inattendue.');
    }
}
