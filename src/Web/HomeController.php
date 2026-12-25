<?php

declare(strict_types=1);

namespace App\Web;

use App\Acces\Domain\Role;
use App\Acces\Security\CurrentActor;
use App\Web\Portfolio\PortfolioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use App\Projet\Repository\ProjectSummary;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** ACC-01: after login, each profile lands on its own home page, built from the visible projects only. */
final class HomeController extends AbstractController
{
    public function __construct(private readonly PortfolioService $portfolio, private readonly CurrentActor $currentActor) {}

    #[Route('/', name: 'app_root', methods: ['GET'])]
    public function root(): Response
    {
        return $this->redirectToRoute('app_home');
    }

    #[Route('/accueil', name: 'app_home', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $visible = $this->portfolio->visibleProjects();
        $role = $this->currentActor->get()?->role;
        $query = trim((string) $request->query->get('q', ''));
        $shown = self::matching($visible->projects, $query);

        return $this->render(Role::Directeur === $role ? 'acces/accueil_directeur.html.twig' : 'acces/accueil_chef.html.twig', [
            'search' => $query,
            'projects' => $shown,
            // The totals follow the rows on screen. A total sitting under a filtered table is read
            // as that table's total: keeping the whole portfolio's figures there would show a
            // number matching nothing visible.
            'sold_days' => '' === $query ? $visible->soldDays : self::sum($shown, static fn(ProjectSummary $p): float => $p->joursVendus ?? 0.0),
            'contract_amount' => '' === $query ? $visible->contractAmount : self::sum($shown, static fn(ProjectSummary $p): float => $p->montantContrat),
        ]);
    }

    /**
     * @param list<ProjectSummary>          $projects
     * @param \Closure(ProjectSummary):float $of
     */
    private static function sum(array $projects, \Closure $of): float
    {
        return array_sum(array_map($of, $projects));
    }

    /**
     * The search of the shared top bar, applied after the rights filter and never before: a filter
     * placed here can only narrow what the person may already see (docs/04, rule 5 of the project).
     *
     * The totals above keep covering the whole portfolio on purpose: they answer "where do I stand",
     * which a search must not change.
     *
     * @param list<ProjectSummary> $projects
     *
     * @return list<ProjectSummary>
     */
    private static function matching(array $projects, string $query): array
    {
        if ('' === $query) {
            return $projects;
        }

        return array_values(array_filter(
            $projects,
            static fn(ProjectSummary $p): bool => false !== mb_stripos($p->nom, $query) || false !== mb_stripos($p->client, $query),
        ));
    }
}
