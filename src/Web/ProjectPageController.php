<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Portfolio\PortfolioService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Project page and cost rates page: same service, hence same rights, as GET /api/projets/{id} and /api/couts-profils. */
final class ProjectPageController extends AbstractController
{
    public function __construct(private readonly PortfolioService $portfolio) {}

    #[Route('/projets/{id}', name: 'app_project', methods: ['GET'], requirements: ['id' => '[A-Za-z0-9_-]{1,16}'])]
    public function project(string $id): Response
    {
        return $this->render('acces/projet.html.twig', ['project' => $this->portfolio->project($id)]);
    }

    #[Route('/couts-profils', name: 'app_cost_rates', methods: ['GET'])]
    public function costRates(): Response
    {
        return $this->render('acces/couts_profils.html.twig', ['rates' => $this->portfolio->dailyCostRates()]);
    }
}
