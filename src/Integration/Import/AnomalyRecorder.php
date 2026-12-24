<?php

declare(strict_types=1);

namespace App\Integration\Import;

use App\Integration\Entity\Anomaly;
use App\Integration\Entity\Import;
use Doctrine\ORM\EntityManagerInterface;

/** Records the anomaly of an unknown identifier; the same line replayed refreshes it. */
final readonly class AnomalyRecorder
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    public function record(Import $import, string $rowKey, UnknownReference $unknown): void
    {
        $anomaly = $this->entityManager->getRepository(Anomaly::class)->findOneBy([
            'fileType' => $import->type,
            'rowKey' => $rowKey,
            'referenceKind' => $unknown->referenceKind,
        ]);

        if ($anomaly !== null) {
            $anomaly->refresh($import, $unknown->getMessage(), $import->importedAt);

            return;
        }

        $this->entityManager->persist(new Anomaly($import, $import->type, $rowKey, $unknown->referenceKind, $unknown->identifier, $unknown->getMessage(), $import->importedAt));
    }
}
