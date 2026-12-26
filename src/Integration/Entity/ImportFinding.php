<?php

declare(strict_types=1);

namespace App\Integration\Entity;

use App\Integration\Import\Finding;
use App\Integration\Import\FindingType;
use Doctrine\ORM\Mapping as ORM;

/** An anomaly of an import, stored: a line of the file (with its number) or a known line the file no longer contains (with its key). */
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
        #[ORM\Column(length: 30, enumType: FindingType::class)]
        public private(set) FindingType $type,
        #[ORM\Column(nullable: true)]
        public private(set) ?int $line,
        #[ORM\Column(length: 160, nullable: true)]
        public private(set) ?string $rowKey,
        #[ORM\Column(type: 'text')]
        public private(set) string $reason,
    ) {}

    public function toFinding(): Finding
    {
        return new Finding($this->type, $this->line, $this->rowKey, $this->reason);
    }
}
