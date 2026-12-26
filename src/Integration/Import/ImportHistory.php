<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Entity\Import;
use Doctrine\ORM\EntityManagerInterface;

/** Reads past imports. */
final readonly class ImportHistory
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    /** @return list<string> keys of the previous import of this file type, empty for the first one */
    public function lastSeenKeys(string $type): array
    {
        $previous = $this->entityManager->getRepository(Import::class)->findOneBy(['type' => $type], ['id' => 'DESC']);

        return $previous?->seenKeys() ?? [];
    }

    public function find(int $id): ?Import
    {
        return $this->entityManager->find(Import::class, $id);
    }

    /** @param string $reference as shown by the API and the screen, e.g. "IMP-0042" */
    public function findByReference(string $reference): ?Import
    {
        return preg_match('/^IMP-(\d+)$/', $reference, $parts) === 1 ? $this->find((int) $parts[1]) : null;
    }

    /** @return list<Import> most recent first */
    public function latest(int $limit): array
    {
        return $this->entityManager->getRepository(Import::class)->findBy([], ['id' => 'DESC'], $limit);
    }
}
