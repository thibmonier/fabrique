<?php

declare(strict_types=1);

namespace App\Integration\Entity;

use App\Integration\Import\Finding;
use App\Integration\Import\FindingType;
use App\Projet\Write\WriteOutcome;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** FR-024: one import of one file, with its date, its author, its counts and what it rejected or found missing. */
#[ORM\Entity]
#[ORM\Table(name: 'imports')]
class Import
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column]
    public private(set) int $linesRead = 0;

    #[ORM\Column]
    public private(set) int $linesCreated = 0;

    #[ORM\Column]
    public private(set) int $linesUpdated = 0;

    #[ORM\Column]
    public private(set) int $linesRejected = 0;

    /**
     * Keys present in the file, to report the missing ones at the next import.
     *
     * shortcut: stored whole on the import; a table of keys is worth it beyond ~100k lines per file.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON, options: ['jsonb' => true])]
    private array $seenKeys = [];

    /** @var Collection<int, ImportFinding> */
    #[ORM\OneToMany(targetEntity: ImportFinding::class, mappedBy: 'import', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $findings;

    public function __construct(
        #[ORM\Column(length: 40)]
        public private(set) string $type,
        #[ORM\Column(length: 255)]
        public private(set) string $fileName,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $importedAt,
        #[ORM\Column(length: 40)]
        public private(set) string $authorId,
    ) {
        $this->findings = new ArrayCollection();
    }

    /** Public identifier shown by the API, e.g. IMP-0042. */
    public function reference(): string
    {
        return sprintf('IMP-%04d', $this->id ?? 0);
    }

    public function countRead(): void
    {
        ++$this->linesRead;
    }

    public function countWritten(WriteOutcome $outcome): void
    {
        match ($outcome) {
            WriteOutcome::Created => ++$this->linesCreated,
            WriteOutcome::Updated => ++$this->linesUpdated,
        };
    }

    public function record(Finding $finding): void
    {
        if ($finding->type->turnsTheLineDown()) {
            ++$this->linesRejected;
        }
        $this->findings->add(new ImportFinding($this, $finding->type, $finding->line, $finding->key, $finding->message));
    }

    /** @return list<Finding> every anomaly of the import, in the order it was found */
    public function findings(): array
    {
        return array_values($this->findings->map(static fn(ImportFinding $f): Finding => $f->toFinding())->toArray());
    }

    /** @param list<string> $keys */
    public function rememberKeys(array $keys): void
    {
        $this->seenKeys = $keys;
    }

    /** @return list<string> */
    public function seenKeys(): array
    {
        return $this->seenKeys;
    }

    /** @return list<ImportFinding> */
    public function rejections(): array
    {
        return array_values($this->findings->filter(static fn(ImportFinding $f): bool => $f->type->turnsTheLineDown())->toArray());
    }

    /** @return list<ImportFinding> */
    public function absences(): array
    {
        return array_values($this->findings->filter(static fn(ImportFinding $f): bool => $f->type === FindingType::AbsentLine)->toArray());
    }
}
