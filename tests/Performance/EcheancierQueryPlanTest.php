<?php

declare(strict_types=1);

namespace App\Tests\Performance;

use App\Web\Portfolio\BillingScheduleRepository;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * TASK-133, PRJ-05: the billing schedule of a project is read through the (projet_id, date_prevue)
 * index, not merely possible to read that way. Needs the migrated test database (see README).
 */
final class EcheancierQueryPlanTest extends KernelTestCase
{
    public function testPrj05TheScheduleOfOneProjectIsReadThroughTheDateIndex(): void
    {
        self::bootKernel();
        $connection = self::getContainer()->get(Connection::class);
        // The query the repository really runs, so that the test follows it when it changes.
        $query = (new \ReflectionClassConstant(BillingScheduleRepository::class, 'INSTALMENTS'))->getValue();
        self::assertIsString($query);

        // On a few rows the planner rightly prefers to scan and sort: forbidding both asks whether
        // an index can serve the filter and the order, whatever the volume and statistics.
        $connection->beginTransaction();
        try {
            $connection->executeStatement('SET LOCAL enable_seqscan = off');
            $connection->executeStatement('SET LOCAL enable_sort = off');
            $plan = $connection->fetchFirstColumn('EXPLAIN ' . $query, ['P001']);
        } finally {
            $connection->rollBack();
        }

        self::assertStringContainsString('idx_echeances_projet_date', implode("\n", array_filter($plan, \is_string(...))));
    }
}
