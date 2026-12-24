<?php

declare(strict_types=1);

namespace App\Web;

use App\Shared\ReferenceDate;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    public function __construct(private readonly ReferenceDate $referenceDate) {}

    #[Route('/sante', name: 'health', methods: ['GET'])]
    public function __invoke(): Response
    {
        $formatter = new \IntlDateFormatter('fr_FR', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'UTC', null, 'd MMMM y');

        return $this->render('health.html.twig', [
            'reference_date_iso' => $this->referenceDate->value->format('Y-m-d'),
            'reference_date_label' => $formatter->format($this->referenceDate->value),
        ]);
    }
}
