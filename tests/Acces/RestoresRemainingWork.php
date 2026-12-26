<?php

declare(strict_types=1);

namespace App\Tests\Acces;

/**
 * US-011 writes to `reste_a_faire`, a table every other test reads as the fixture dataset. A test
 * that writes puts the table back as it found it, whatever happens in between (rule 07: no test
 * leaves a trace for the next one). A transaction would not do: the web client may run on another
 * kernel, hence another connection, than the test's own.
 *
 * Use in an AccesWebTestCase: call snapshotRemainingWork() in setUp and restoreRemainingWork() in tearDown.
 */
trait RestoresRemainingWork
{
    /** @var list<array<string, mixed>> */
    private array $remainingWorkSnapshot = [];

    private function snapshotRemainingWork(): void
    {
        $this->remainingWorkSnapshot = $this->connection()->fetchAllAssociative('SELECT * FROM reste_a_faire');
    }

    private function restoreRemainingWork(): void
    {
        $this->connection()->executeStatement('TRUNCATE reste_a_faire');
        foreach ($this->remainingWorkSnapshot as $row) {
            $this->connection()->insert('reste_a_faire', $row);
        }
    }
}
