<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Import\AnomalyReport;
use App\Integration\Import\ImportHistory;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<AnomalyList> */
final readonly class AnomalyProvider implements ProviderInterface
{
    public function __construct(private ImportHistory $history) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AnomalyList
    {
        $request = $context['request'] ?? null;
        $reference = $request instanceof Request ? $request->query->get('import') : null;
        if (!is_string($reference) || $reference === '') {
            throw ProblemException::badRequest('Le paramètre « import » est obligatoire : indiquez la référence de l\'import, par exemple IMP-0042.');
        }
        $import = $this->history->findByReference($reference);

        return $import === null
            ? throw ProblemException::notFound('Import introuvable : ' . $reference . '.')
            : AnomalyList::fromReport(AnomalyReport::of($import));
    }
}
