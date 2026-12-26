<?php

declare(strict_types=1);

namespace App\Web;

use App\Web\Portfolio\BillingSheetLine;
use App\Web\Portfolio\BillingSheet;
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
        $sheets = array_map($this->presenter->present(...), $this->schedules->visible());

        return $this->render('portefeuille/echeancier.html.twig', ['sheets' => $sheets, 'single' => false, 'late' => self::lateInstalments($sheets)]);
    }

    #[Route('/echeancier/{id}', name: 'app_billing_project', methods: ['GET'], requirements: ['id' => '[A-Za-z0-9_-]{1,16}'])]
    public function project(string $id): Response
    {
        $sheets = [$this->presenter->present($this->schedules->forProject($id))];

        return $this->render('portefeuille/echeancier.html.twig', ['sheets' => $sheets, 'single' => true, 'late' => self::lateInstalments($sheets)]);
    }

    /**
     * What the page title states (US-035): the overdue instalments the repository already marked.
     *
     * @param list<BillingSheet> $sheets
     */
    private static function lateInstalments(array $sheets): int
    {
        $late = 0;
        foreach ($sheets as $sheet) {
            $late += count(array_filter($sheet->lines, static fn(BillingSheetLine $l): bool => null !== $l->late));
        }

        return $late;
    }
}
