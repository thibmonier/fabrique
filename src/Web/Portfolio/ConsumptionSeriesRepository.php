<?php

declare(strict_types=1);

namespace App\Web\Portfolio;

use App\Pilotage\Ratio;
use Doctrine\DBAL\Connection;

/**
 * The rows the consumption chart reads: the days entered by week (`temps`, indexed by project and
 * week since ADR-03) and the remaining work by entry date. Read only; choosing the weeks and the
 * entry each date reads is Pilotage's (ConsumptionSeries).
 *
 * shortcut: reads the Temps and Suivi tables directly, as ProjectFactsRepository does; give those
 * modules read interfaces when they get them.
 */
final readonly class ConsumptionSeriesRepository
{
    public function __construct(private Connection $connection) {}

    /** @return array<string, Ratio> days by Monday (Y-m-d), people together */
    public function weeks(string $projectId): array
    {
        return $this->sums('SELECT semaine_du AS day, SUM(jours) AS days FROM temps WHERE projet_id = ? GROUP BY semaine_du', $projectId);
    }

    /** @return array<string, Ratio> days by entry date (Y-m-d), all lots of the date together */
    public function remaining(string $projectId): array
    {
        return $this->sums('SELECT date_saisie AS day, SUM(jours) AS days FROM reste_a_faire WHERE projet_id = ? GROUP BY date_saisie', $projectId);
    }

    /** @return array<string, Ratio> */
    private function sums(string $sql, string $projectId): array
    {
        $sums = [];
        foreach ($this->connection->fetchAllAssociative($sql, [$projectId]) as $row) {
            $day = $row['day'];
            $days = $row['days'];
            if (!is_string($day) || !is_scalar($days)) {
                throw new \UnexpectedValueException('Valeur de colonne inattendue.');
            }
            $sums[$day] = Ratio::fromDecimal((string) $days);
        }

        return $sums;
    }
}
