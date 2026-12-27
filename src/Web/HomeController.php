<?php

declare(strict_types=1);

namespace App\Web;

use App\Acces\Domain\Role;
use App\Acces\Security\CurrentActor;
use App\Web\Portfolio\HomeAlertsService;
use App\Web\Portfolio\HomeFiguresService;
use App\Web\Portfolio\PortfolioService;
use App\Web\Portfolio\WeeklyTodoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** ACC-01: after login, each profile lands on its own home page, built from the visible projects only. */
final class HomeController extends AbstractController
{
    public function __construct(
        private readonly PortfolioService $portfolio,
        private readonly CurrentActor $currentActor,
        private readonly HomeAlertsService $alerts,
        private readonly WeeklyTodoService $todo,
        private readonly HomeFiguresService $figures,
    ) {}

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
        $shown = $visible->matching($query);

        $page = [
            'search' => $query,
            'projects' => $shown->projects,
            'sold_days' => $shown->soldDays,
            'contract_amount' => $shown->contractAmount,
        ];
        if (Role::Directeur === $role) {
            return $this->render('acces/accueil_directeur.html.twig', $page);
        }

        return $this->render('acces/accueil_chef.html.twig', $page + $this->managerRegions());
    }

    /** @return array<string, mixed> the regions of the manager's home, each read from the service the API also reads */
    private function managerRegions(): array
    {
        $alerts = $this->alerts->current();

        return ['alerts' => $alerts, 'todo' => $this->todo->current(), 'home_figures' => $this->figures->current()];
    }
}
