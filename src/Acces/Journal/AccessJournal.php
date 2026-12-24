<?php

declare(strict_types=1);

namespace App\Acces\Journal;

use App\Acces\Domain\AccessEvent;
use App\Acces\Entity\JournalEntry;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Records security events (OWASP A09). It never receives a password or a token, and an e-mail
 * address is reduced to a keyed hash before it is stored.
 */
final readonly class AccessJournal
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private string $secret,
    ) {}

    public function record(AccessEvent $event, ?string $userId = null, ?string $identifier = null, ?string $detail = null): void
    {
        $entry = new JournalEntry(
            \DateTimeImmutable::createFromInterface($this->clock->now()),
            $event,
            $userId,
            null === $identifier ? null : $this->fingerprint($identifier),
            null === $detail ? null : mb_substr($detail, 0, 200),
        );
        $this->entityManager->persist($entry);
        $this->entityManager->flush();
    }

    /** Keyed, truncated: enough to spot the same target twice, useless to recover the address. */
    public function fingerprint(string $identifier): string
    {
        return substr(hash_hmac('sha256', mb_strtolower(trim($identifier)), $this->secret), 0, 16);
    }
}
