<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Acces\Domain\AccessPolicy;
use App\Acces\Http\AccessGate;
use App\Finance\Cost\CostFilter;
use App\Web\Portfolio\BillingScheduleRepository;
use App\Web\Portfolio\PortfolioService;
use App\Web\Portfolio\ProjectListRepository;
use App\Web\Portfolio\ProjectListRow;
use App\Web\Portfolio\ProjectSort;
use App\Web\Portfolio\ProjectStatusService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Read side of the API. Everything it returns comes from PortfolioService, the same service the
 * screens use, so the two channels cannot grant different rights.
 *
 * @implements ProviderInterface<object>
 */
final readonly class PortfolioProvider implements ProviderInterface
{
    private const DEFAULT_PAGE_SIZE = 25;
    private const MAX_PAGE_SIZE = 100;

    public function __construct(
        private PortfolioService $portfolio,
        private ProjectListRepository $list,
        private ProjectStatusService $statuses,
        private StatusPayload $statusPayload,
        private BillingScheduleRepository $schedules,
        private BillingSchedulePayload $schedulePayload,
        private AccessGate $gate,
        private AccessPolicy $policy,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $request = $context['request'] ?? null;
        $request = $request instanceof Request ? $request : null;

        return match ($operation->getClass()) {
            Me::class => Me::fromActor($this->gate->authorizeAuthenticated(), $this->policy),
            ProjectList::class => $this->projectList((int) ($request?->query->get('page') ?? 1), (int) ($request?->query->get('par_page') ?? self::DEFAULT_PAGE_SIZE), $this->param($request?->query->get('q')) ?? '', $this->sort($request)),
            ProjectView::class => $this->projectView($this->identifier($uriVariables)),
            BillingScheduleResource::class => $this->schedulePayload->from($this->schedules->forProject($this->identifier($uriVariables))),
            ProfileCostRates::class => new ProfileCostRates($this->portfolio->dailyCostRates()),
            CostTotal::class => $this->costTotal($request),
            default => throw new \LogicException('Unsupported resource: ' . $operation->getClass()),
        };
    }

    private function projectView(string $id): ProjectView
    {
        $project = $this->portfolio->project($id);

        $health = $this->statuses->forProject($id);

        return ProjectView::fromSummary($project, IndicatorsPayload::from($health->indicators) + ['statut_calcule' => $this->statusPayload->from($health)]);
    }

    private function projectList(int $page, int $perPage, string $search, ProjectSort $sort): ProjectList
    {
        $page = max(1, $page);
        $perPage = min(self::MAX_PAGE_SIZE, max(1, $perPage));
        $view = $this->list->list($sort, $search);
        $rows = $view->rows;

        return new ProjectList(
            array_map($this->member(...), array_slice($rows, ($page - 1) * $perPage, $perPage)),
            count($rows),
            $page,
            $perPage,
            ['jours_vendus' => $view->soldDays, 'montant_contrat' => $view->contractAmount],
        );
    }

    private function member(ProjectListRow $row): ProjectView
    {
        return ProjectView::fromSummary($row->project, ['statut_calcule' => $this->statusPayload->from($row->health)]);
    }

    /** An unknown sort is a 400, as on the screen: a typo must not silently give another order. */
    private function sort(?Request $request): ProjectSort
    {
        try {
            return ProjectSort::fromQuery($this->param($request?->query->get('tri')));
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }
    }

    private function costTotal(?Request $request): CostTotal
    {
        $q = $request?->query;
        $result = $this->portfolio->costTotal(new CostFilter(
            $this->param($q?->get('site')),
            $this->param($q?->get('profil')),
            $this->param($q?->get('collaborateur')),
            $this->param($q?->get('projet')),
        ));
        $cents = $result->total->amountCents;

        return new CostTotal(null === $cents ? null : $cents / 100, $result->total->isMasked(), $result->total->reason, $result->days);
    }

    /** @param array<string, mixed> $uriVariables */
    private function identifier(array $uriVariables): string
    {
        $id = $uriVariables['id'] ?? null;

        return is_string($id) ? $id : throw new \InvalidArgumentException('Identifiant de projet attendu.');
    }

    private function param(mixed $value): ?string
    {
        return is_string($value) && '' !== $value ? $value : null;
    }
}
