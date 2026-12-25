<?php

declare(strict_types=1);

namespace App\Web\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Acces\Domain\AccessPolicy;
use App\Acces\Http\AccessGate;
use App\Finance\Cost\CostFilter;
use App\Projet\Repository\ProjectSummary;
use App\Web\Portfolio\PortfolioService;
use App\Web\Portfolio\ProjectStatusService;
use Symfony\Component\HttpFoundation\Request;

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
        private ProjectStatusService $statuses,
        private StatusPayload $statusPayload,
        private AccessGate $gate,
        private AccessPolicy $policy,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $request = $context['request'] ?? null;
        $request = $request instanceof Request ? $request : null;

        return match ($operation->getClass()) {
            Me::class => Me::fromActor($this->gate->authorizeAuthenticated(), $this->policy),
            ProjectList::class => $this->projectList((int) ($request?->query->get('page') ?? 1), (int) ($request?->query->get('par_page') ?? self::DEFAULT_PAGE_SIZE), $this->param($request?->query->get('q')) ?? ''),
            ProjectView::class => $this->projectView($this->identifier($uriVariables)),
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

    private function projectList(int $page, int $perPage, string $search): ProjectList
    {
        $page = max(1, $page);
        $perPage = min(self::MAX_PAGE_SIZE, max(1, $perPage));
        $visible = $this->portfolio->visibleProjects()->matching($search);
        $slice = array_slice($visible->projects, ($page - 1) * $perPage, $perPage);

        return new ProjectList(
            array_map(fn(ProjectSummary $p): ProjectView => ProjectView::fromSummary($p, ['statut_calcule' => $this->statusPayload->from($this->statuses->forProject($p->id))]), $slice),
            count($visible->projects),
            $page,
            $perPage,
            ['jours_vendus' => $visible->soldDays, 'montant_contrat' => $visible->contractAmount],
        );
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
