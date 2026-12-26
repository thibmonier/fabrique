<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Portfolio\BillingScheduleRepository;
use App\Web\Portfolio\BillingSchedulePresenter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** PRJ-05: the billing schedule, of every project the caller may see or of one. Same repository, hence same rights and figures, as GET /api/projets/{id}/echeances. */
final class BillingScheduleController extends AbstractController
{
    public function __construct(private readonly BillingScheduleRepository $schedules, private readonly BillingSchedulePresenter $presenter) {}

    #[Route('/echeancier', name: 'app_billing', methods: ['GET'])]
    public function all(): Response
    {
        return $this->render('portefeuille/echeancier.html.twig', ['sheets' => array_map($this->presenter->present(...), $this->schedules->visible()), 'single' => false]);
    }

    #[Route('/echeancier/{id}', name: 'app_billing_project', methods: ['GET'], requirements: ['id' => '[A-Za-z0-9_-]{1,16}'])]
    public function project(string $id): Response
    {
        return $this->render('portefeuille/echeancier.html.twig', ['sheets' => [$this->presenter->present($this->schedules->forProject($id))], 'single' => true]);
    }
}
