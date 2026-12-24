<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\AccessEvent;
use App\Acces\Entity\JournalEntry;
use App\Acces\Journal\AccessJournal;
use Doctrine\ORM\EntityManagerInterface;

/**
 * US-008 / OWASP A09 (rule 11): the journal records what happened, when, and to whom, and keeps
 * neither an e-mail address nor anything it was not given.
 */
final class AccessJournalTest extends AccesWebTestCase
{
    private EntityManagerInterface $em;
    private AccessJournal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->journal = new AccessJournal($this->em, $this->clock, 'secret-one');
    }

    public function testAnEventIsStoredWithItsTimeUserFingerprintAndDetail(): void
    {
        $this->journal->record(AccessEvent::AccessRefused, 'U01', 'camille.roux@example.invalid', 'project.view: 404');

        $entry = $this->onlyEntry();
        self::assertNotNull($entry->getId());
        self::assertSame(AccessEvent::AccessRefused, $entry->getEvenement());
        self::assertSame('U01', $entry->getUtilisateurId());
        self::assertSame('project.view: 404', $entry->getDetail());
        self::assertSame($this->journal->fingerprint('camille.roux@example.invalid'), $entry->getIdentifiantEmpreinte());
        self::assertSame($this->clock->now()->format('c'), $entry->getSurvenuLe()->format('c'));
    }

    public function testOptionalFieldsStayEmptyWhenNothingWasGiven(): void
    {
        $this->journal->record(AccessEvent::Logout);

        $entry = $this->onlyEntry();
        self::assertNull($entry->getUtilisateurId());
        self::assertNull($entry->getIdentifiantEmpreinte());
        self::assertNull($entry->getDetail());
    }

    public function testEventTimeFollowsTheInjectedClock(): void
    {
        $this->journal->record(AccessEvent::LoginSuccess, 'U01');
        $this->clock->sleep(3600);
        $this->journal->record(AccessEvent::Logout, 'U01');

        $times = $this->em->getConnection()->fetchFirstColumn('SELECT survenu_le FROM journal_acces ORDER BY id');
        self::assertSame('2027-01-18 09:00:00', substr(self::text($times[0]), 0, 19));
        self::assertSame('2027-01-18 10:00:00', substr(self::text($times[1]), 0, 19));
    }

    public function testALongDetailIsTruncatedToTheColumnSize(): void
    {
        $this->journal->record(AccessEvent::AccessRefused, null, null, str_repeat('é', 500));

        self::assertSame(200, mb_strlen((string) $this->onlyEntry()->getDetail()));
    }

    public function testFingerprintIsStableCaseAndSpaceInsensitiveAndNotTheAddress(): void
    {
        $fingerprint = $this->journal->fingerprint('camille.roux@example.invalid');

        self::assertSame($fingerprint, $this->journal->fingerprint('  Camille.Roux@Example.INVALID '));
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $fingerprint);
        self::assertNotSame($fingerprint, $this->journal->fingerprint('hugo.lemaire@example.invalid'));
    }

    public function testFingerprintIsKeyedSoItCannotBeRecomputedWithoutTheSecret(): void
    {
        $other = new AccessJournal($this->em, $this->clock, 'secret-two');

        self::assertNotSame($this->journal->fingerprint('camille.roux@example.invalid'), $other->fingerprint('camille.roux@example.invalid'));
        self::assertNotSame(substr(hash('sha256', 'camille.roux@example.invalid'), 0, 16), $this->journal->fingerprint('camille.roux@example.invalid'));
    }

    private function onlyEntry(): JournalEntry
    {
        $this->em->clear();
        $entries = $this->em->getRepository(JournalEntry::class)->findAll();
        self::assertCount(1, $entries);

        return $entries[0];
    }
}
