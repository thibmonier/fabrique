<?php

declare(strict_types=1);

namespace App\Integration\Entity;

use Doctrine\ORM\Mapping as ORM;

/** A line rejected by an import (with its number), or a known line the file no longer contains (with its key). */
#[ORM\Entity]
#[ORM\Table(name: 'import_findings')]
class ImportFinding
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'findings')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Import $import,
        #[ORM\Column(length: 20, enumType: FindingKind::class)]
        public private(set) FindingKind $kind,
        #[ORM\Column(nullable: true)]
        public private(set) ?int $line,
        #[ORM\Column(length: 160, nullable: true)]
        public private(set) ?string $rowKey,
        #[ORM\Column(type: 'text')]
        public private(set) string $reason,
    ) {}
}
