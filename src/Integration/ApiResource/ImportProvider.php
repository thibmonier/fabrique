<?php

declare(strict_types=1);

namespace App\Integration\ApiResource;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Integration\Import\ImportHistory;

/** @implements ProviderInterface<ImportResource> */
final readonly class ImportProvider implements ProviderInterface
{
    public function __construct(private ImportHistory $history) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ImportResource
    {
        $id = $uriVariables['id'] ?? '';
        $reference = is_string($id) ? $id : '';
        $number = preg_match('/^IMP-(\d+)$/', $reference, $parts) === 1 ? (int) $parts[1] : null;
        $import = $number === null ? null : $this->history->find($number);

        return $import === null ? throw ProblemException::notFound('Import introuvable : ' . $reference . '.') : ImportResource::fromImport($import);
    }
}
