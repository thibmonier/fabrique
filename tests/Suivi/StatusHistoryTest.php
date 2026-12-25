<?php

declare(strict_types=1);

namespace App\Tests\Suivi;

use App\Suivi\Status\StatusHistoryReader;
use App\Suivi\Status\StatusHistoryWriter;
use App\Suivi\Status\StatusSnapshot;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * US-007 (persistence layer): the status is recorded when it changes, not at each read. Needs the
 * migrated test database (see README).
 */
final class StatusHistoryTest extends KernelTestCase
{
    private const PROJECT = 'ZZ01';

    private StatusHistoryWriter $writer;
    private StatusHistoryReader $reader;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->writer = self::getContainer()->get(StatusHistoryWriter::class);
        $this->reader = self::getContainer()->get(StatusHistoryReader::class);
        $this->connection()->executeStatement('DELETE FROM historique_statuts WHERE projet_id = ?', [self::PROJECT]);
    }

    protected function tearDown(): void
    {
        $this->connection()->executeStatement('DELETE FROM historique_statuts WHERE projet_id = ?', [self::PROJECT]);
        parent::tearDown();
    }

    public function testUs007TheFirstCalculationOfAProjectIsRecordedWithoutAPreviousStatus(): void
    {
        $recorded = $this->writer->record($this->snapshot('rouge', 'derive'), new \DateTimeImmutable('2027-01-18'));

        self::assertTrue($recorded);
        $rows = $this->reader->forProject(self::PROJECT);
        self::assertCount(1, $rows);
        self::assertNull($rows[0]->previous);
        self::assertSame('rouge', $rows[0]->status);
        self::assertSame('derive', $rows[0]->trigger);
        self::assertSame('2027-01-18', $rows[0]->on->format('Y-m-d'));
    }

    public function testUs007AnUnchangedStatusAddsNoRowHoweverOftenItIsRead(): void
    {
        $this->writer->record($this->snapshot('orange', 'derive'), new \DateTimeImmutable('2027-01-18'));

        foreach (range(1, 20) as $unused) {
            self::assertFalse($this->writer->record($this->snapshot('orange', 'derive'), new \DateTimeImmutable('2027-01-19')));
        }

        self::assertCount(1, $this->reader->forProject(self::PROJECT));
    }

    public function testUs007AChangeKeepsTheDateTheOldAndNewStatusAndTheReasons(): void
    {
        $this->writer->record($this->snapshot('orange', 'derive'), new \DateTimeImmutable('2027-01-11'));
        $reasons = [['critere' => 'derive', 'statut' => 'rouge', 'valeur' => '12.50', 'seuil' => '10', 'unite' => '%']];

        $this->writer->record($this->snapshot('rouge', 'derive', $reasons), new \DateTimeImmutable('2027-01-18'));

        $latest = $this->reader->forProject(self::PROJECT)[1];
        self::assertSame(['orange', 'rouge', '2027-01-18'], [$latest->previous, $latest->status, $latest->on->format('Y-m-d')]);
        self::assertEquals($reasons, $latest->reasons);
    }

    public function testUs007ReturningUnderTheThresholdAddsALineAndKeepsThePreviousHistory(): void
    {
        $this->writer->record($this->snapshot('rouge', 'derive'), new \DateTimeImmutable('2027-01-11'));
        $this->writer->record($this->snapshot('vert', null), new \DateTimeImmutable('2027-01-18'));

        $rows = $this->reader->forProject(self::PROJECT);

        self::assertSame(['rouge', 'vert'], array_map(static fn($r) => $r->status, $rows));
        self::assertSame('rouge', $rows[1]->previous);
        self::assertNull($rows[1]->trigger);
    }

    public function testUs007TwoChangesOnTheSameDayKeepTheirOrderAndTheLatestIsTheCurrentStatus(): void
    {
        $day = new \DateTimeImmutable('2027-01-18');
        $this->writer->record($this->snapshot('orange', 'derive'), $day);
        $this->writer->record($this->snapshot('rouge', 'derive'), $day);
        $this->writer->record($this->snapshot('orange', 'derive'), $day);

        self::assertSame(['orange', 'rouge', 'orange'], array_map(static fn($r) => $r->status, $this->reader->forProject(self::PROJECT)));
        self::assertSame('orange', $this->reader->latest(self::PROJECT)?->status);
    }

    public function testUs007AProjectWithNoHistoryHasNoLatestChange(): void
    {
        self::assertNull($this->reader->latest(self::PROJECT));
        self::assertSame([], $this->reader->forProject(self::PROJECT));
    }

    public function testUs007TheHistoryOfAProjectIsNotMixedWithAnother(): void
    {
        $this->writer->record($this->snapshot('rouge', 'derive'), new \DateTimeImmutable('2027-01-18'));
        $this->writer->record(new StatusSnapshot('ZZ02', 'vert', null, []), new \DateTimeImmutable('2027-01-18'));

        try {
            self::assertSame('rouge', $this->reader->latest(self::PROJECT)?->status);
        } finally {
            $this->connection()->executeStatement("DELETE FROM historique_statuts WHERE projet_id = 'ZZ02'");
        }
    }

    /** @param list<array<string, string>> $reasons */
    private function snapshot(string $status, ?string $trigger, array $reasons = []): StatusSnapshot
    {
        return new StatusSnapshot(self::PROJECT, $status, $trigger, $reasons);
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
