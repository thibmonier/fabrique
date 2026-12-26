<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Portfolio\StaffingService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * PRJ-08: the staffing over eight weeks. Same service, hence same scope and figures, as GET /api/projets/{id}/staffing.
 *
 * shortcut: /staffing renders every visible project on one page, with no filter by site or profile
 * (twelve projects at most in the prototype); add the filters of the mockup with the staffing dashboard (docs/06).
 */
final class StaffingController extends AbstractController
{
    public function __construct(private readonly StaffingService $staffing) {}

    #[Route('/staffing', name: 'app_staffing', methods: ['GET'])]
    public function overview(): Response
    {
        return $this->render('portefeuille/staffing.html.twig', ['view' => $this->staffing->visibleProjects(), 'single' => false]);
    }

    #[Route('/staffing/{id}', name: 'app_staffing_project', methods: ['GET'], requirements: ['id' => '[A-Za-z0-9_-]{1,16}'])]
    public function project(string $id): Response
    {
        return $this->render('portefeuille/staffing.html.twig', ['view' => $this->staffing->project($id), 'single' => true]);
    }
}
