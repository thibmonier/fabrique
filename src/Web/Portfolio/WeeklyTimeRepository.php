<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;
use Doctrine\DBAL\Connection;

/**
 * Days entered on some projects for one week. It takes project identifiers its caller has already
 * restricted to the actor's scope and checks no right itself.
 *
 * shortcut: reads `temps` directly, as ProjectFactsRepository does; give the Temps module a read
 * interface when a second module needs it.
 */
final readonly class WeeklyTimeRepository
{
    public function __construct(private Connection $connection) {}

    /** @param list<string> $projectIds */
    public function entered(array $projectIds, \DateTimeImmutable $monday): Ratio
    {
        if ([] === $projectIds) {
            return Ratio::fromInt(0);
        }
        $days = $this->connection->fetchOne(
            'SELECT COALESCE(SUM(jours), 0) FROM temps WHERE semaine_du = ? AND projet_id IN (' . implode(',', array_fill(0, count($projectIds), '?')) . ')',
            [$monday->format('Y-m-d'), ...$projectIds],
        );

        return Ratio::fromDecimal(is_scalar($days) ? (string) $days : '0');
    }
}
