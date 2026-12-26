<?php

declare(strict_types=1);

namespace App\Web;

use App\Pilotage\Status;
use App\Web\Portfolio\ProjectListLine;
use App\Web\Portfolio\ProjectListPresenter;
use App\Web\Portfolio\ProjectListRepository;
use App\Web\Portfolio\ProjectSort;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** PRJ-01: the list of projects. The sort travels in the URL, so a sorted list can be shared and Back returns to it. */
final class ProjectListController extends AbstractController
{
    public function __construct(private readonly ProjectListRepository $projects, private readonly ProjectListPresenter $presenter) {}

    #[Route('/projets', name: 'app_projects', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        try {
            $sort = ProjectSort::fromQuery($request->query->getString('tri'));
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }
        $search = trim($request->query->getString('q'));
        $view = $this->projects->list($sort, $search);

        $lines = array_map($this->presenter->line(...), $view->rows);

        return $this->render('portefeuille/liste.html.twig', [
            'sort' => $sort,
            'search' => $search,
            'lines' => $lines,
            // What the page title states (US-035): the figure comes from the status Pilotage set.
            'alerts' => count(array_filter($lines, static fn(ProjectListLine $l): bool => Status::Green !== $l->status)),
        ]);
    }
}
