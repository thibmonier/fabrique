<?php

declare(strict_types=1);

namespace App\Web;

use App\Acces\Domain\Role;
use App\Acces\Security\CurrentActor;
use App\Web\Portfolio\PortfolioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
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
    public function __invoke(): Response
    {
        $visible = $this->portfolio->visibleProjects();
        $role = $this->currentActor->get()?->role;

        return $this->render(Role::Directeur === $role ? 'acces/accueil_directeur.html.twig' : 'acces/accueil_chef.html.twig', [
            'projects' => $visible->projects,
            'sold_days' => $visible->soldDays,
            'contract_amount' => $visible->contractAmount,
        ]);
    }
}
