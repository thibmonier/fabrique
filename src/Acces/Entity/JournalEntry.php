<?php

declare(strict_types=1);

namespace App\Acces\Entity;

use App\Acces\Domain\AccessEvent;
use Doctrine\ORM\Mapping as ORM;

/**
 * One access event. It never holds a password, a token, a full e-mail address or an IP address:
 * a failed login keeps a truncated hash of the identifier, enough to spot a repeated target.
 */
#[ORM\Entity]
#[ORM\Table(name: 'journal_acces')]
class JournalEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(type: 'datetime_immutable')]
        private readonly \DateTimeImmutable $survenuLe,
        #[ORM\Column(length: 30, enumType: AccessEvent::class)]
        private readonly AccessEvent $evenement,
        #[ORM\Column(length: 8, nullable: true)]
        private readonly ?string $utilisateurId,
        #[ORM\Column(length: 16, nullable: true)]
        private readonly ?string $identifiantEmpreinte,
        #[ORM\Column(length: 200, nullable: true)]
        private readonly ?string $detail,
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvenement(): AccessEvent
    {
        return $this->evenement;
    }

    public function getUtilisateurId(): ?string
    {
        return $this->utilisateurId;
    }

    public function getIdentifiantEmpreinte(): ?string
    {
        return $this->identifiantEmpreinte;
    }

    public function getDetail(): ?string
    {
        return $this->detail;
    }

    public function getSurvenuLe(): \DateTimeImmutable
    {
        return $this->survenuLe;
    }
}
