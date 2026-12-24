<?php

declare(strict_types=1);

namespace App\Integration\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * docs/03: an unknown identifier creates an anomaly, never an object. One anomaly per file type,
 * line key and kind of reference: replaying a file refreshes it instead of duplicating it.
 */
#[ORM\Entity]
#[ORM\Table(name: 'anomalies')]
#[ORM\UniqueConstraint(name: 'anomalies_unique', columns: ['file_type', 'row_key', 'reference_kind'])]
class Anomaly
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Import $import,
        #[ORM\Column(length: 40)]
        public private(set) string $fileType,
        #[ORM\Column(length: 160)]
        public private(set) string $rowKey,
        #[ORM\Column(length: 40)]
        public private(set) string $referenceKind,
        #[ORM\Column(length: 80)]
        public private(set) string $identifier,
        #[ORM\Column(type: 'text')]
        public private(set) string $reason,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $detectedAt,
    ) {}

    public function refresh(Import $import, string $reason, \DateTimeImmutable $detectedAt): void
    {
        $this->import = $import;
        $this->reason = $reason;
        $this->detectedAt = $detectedAt;
    }
}
