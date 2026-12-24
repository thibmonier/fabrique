<?php

declare(strict_types=1);

namespace App\Tests\Performance;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use App\Pilotage\ProjectCalculator;
use App\Web\Portfolio\ProjectFactsRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * ADR-03 / US-005: measures the bet "calculate at read time, store no indicator" against its
 * target of 2 seconds for 95 % of requests, on the reference volume of docs/05: 50 people,
 * 100 projects, 5 years of history.
 *
 * It is not part of the suite (group "performance", excluded by phpunit.xml.dist) and it WIPES the
 * tables it fills. Never run it on the shared test database: TEST_TOKEN selects a throwaway one.
 *
 *   docker compose exec -e TEST_TOKEN=perf app php bin/console doctrine:database:create --env=test
 *   docker compose exec -e TEST_TOKEN=perf app php bin/console doctrine:migrations:migrate -n --env=test
 *   docker compose exec -e TEST_TOKEN=perf -e MEASURE_ADR03=1 app bin/phpunit --group performance
 *
 * The figures are printed on stderr; a result above the target fails the test, which reopens ADR-03.
 */
#[Group('performance')]
final class ReadTimeMeasurementTest extends WebTestCase
{
    private const PEOPLE = 50;
    private const PROJECTS = 100;
    private const WEEKS = 260;
    private const TARGET_MILLISECONDS = 2000.0;
    private const REQUESTS = 300;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        if ('1' !== getenv('MEASURE_ADR03') || 'perf' !== getenv('TEST_TOKEN')) {
            self::markTestSkipped('Mesure ADR-03 : définir MEASURE_ADR03=1 et TEST_TOKEN=perf (base jetable).');
        }
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testReadingAProjectStaysUnderTheTargetOnTheReferenceVolume(): void
    {
        $rows = $this->generateDataset($this->db());
        $password = bin2hex(random_bytes(12));
        $this->createDirector($password);
        $this->client->jsonRequest('POST', '/api/login', ['email' => 'directeur@example.invalid', 'password' => $password]);
        self::assertResponseIsSuccessful();

        $http = $this->measure(fn(int $i) => $this->client->request('GET', sprintf('/api/projets/PERF%03d', 1 + $i % self::PROJECTS)), self::REQUESTS);
        $engine = $this->measureEngine();
        $allProjects = $this->measureAllProjects();

        $this->report($rows, $http, $engine, $allProjects);
        self::assertLessThan(self::TARGET_MILLISECONDS, $this->percentile($http, 95), 'p95 of GET /api/projets/{id}');
        self::assertLessThan(self::TARGET_MILLISECONDS, $allProjects, 'All 100 projects, one after the other (worst case of a dashboard)');
    }

    /** @return list<float> milliseconds of the data-and-calculation path, without HTTP */
    private function measureEngine(): array
    {
        $facts = self::getContainer()->get(ProjectFactsRepository::class);
        $calculator = new ProjectCalculator();

        return $this->measure(function (int $i) use ($facts, $calculator): void {
            $found = $facts->find(sprintf('PERF%03d', 1 + $i % self::PROJECTS));
            self::assertNotNull($found);
            $calculator->calculate($found);
        }, self::REQUESTS);
    }

    private function measureAllProjects(): float
    {
        $facts = self::getContainer()->get(ProjectFactsRepository::class);
        $calculator = new ProjectCalculator();
        $start = hrtime(true);
        for ($i = 1; $i <= self::PROJECTS; ++$i) {
            $found = $facts->find(sprintf('PERF%03d', $i));
            self::assertNotNull($found);
            $calculator->calculate($found);
        }

        return (hrtime(true) - $start) / 1e6;
    }

    /**
     * @param \Closure(int): mixed $call
     *
     * @return list<float> sorted durations in milliseconds
     */
    private function measure(\Closure $call, int $times): array
    {
        $durations = [];
        for ($i = 0; $i < $times; ++$i) {
            $start = hrtime(true);
            $call($i);
            $durations[] = (hrtime(true) - $start) / 1e6;
        }
        sort($durations);

        return $durations;
    }

    /** @param list<float> $sorted */
    private function percentile(array $sorted, int $p): float
    {
        return $sorted[(int) max(0, ceil($p / 100 * count($sorted)) - 1)];
    }

    /**
     * @param array<string, int> $rows
     * @param list<float> $http
     * @param list<float> $engine
     */
    private function report(array $rows, array $http, array $engine, float $allProjects): void
    {
        file_put_contents('php://stderr', "\nADR-03: " . json_encode($rows) . "\n"
            . $this->line('GET /api/projets/{id} (HTTP)', $http)
            . $this->line('Facts + calculation (no HTTP)', $engine)
            . sprintf("  %-34s %7.1f ms\n", '100 projects, one after the other', $allProjects));
    }

    /** @param list<float> $sorted */
    private function line(string $name, array $sorted): string
    {
        return sprintf("  %-34s p50 %7.1f ms   p95 %7.1f ms   max %7.1f ms\n", $name, $this->percentile($sorted, 50), $this->percentile($sorted, 95), $this->percentile($sorted, 100));
    }

    private function createDirector(string $password): void
    {
        $this->db()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');
        self::getContainer()->get(UserProvisioner::class)->create('U09', 'directeur@example.invalid', 'Direction (compte fictif)', Role::Directeur, null, $password);
    }

    private function db(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    /**
     * Fictional volume: every person works on two projects each week for 260 weeks, each project
     * has a weekly remaining-work entry over three lots for 260 weeks, twelve instalments, and the
     * rates change once a year.
     *
     * @return array<string, int> rows written per table
     */
    private function generateDataset(Connection $db): array
    {
        $db->executeStatement('TRUNCATE collaborateurs, couts_profils, projets, temps, reste_a_faire, echeances');
        $db->executeStatement("INSERT INTO collaborateurs SELECT 'C' || lpad(n::text, 3, '0'), 'Personne ' || n, (ARRAY['Chef de projet','Dév. front','Dév. back','UX / UI','QA','Architecte'])[1 + n % 6], 'Site A', true, 5 FROM generate_series(1, ?) n", [self::PEOPLE]);
        $db->executeStatement("INSERT INTO couts_profils SELECT p, 380 + 10 * y + 5 * length(p), DATE '2022-01-01' + y * 365 FROM unnest(ARRAY['Chef de projet','Dév. front','Dév. back','UX / UI','QA','Architecte']) p, generate_series(0, 5) y");
        $db->executeStatement("INSERT INTO projets SELECT 'PERF' || lpad(n::text, 3, '0'), 'Projet ' || n, 'Client de test', 'Forfait', 'C' || lpad((1 + n % 10)::text, 3, '0'), 200 + 6 * n, 120000 + 1500 * n, 'actif', 'Livraison', DATE '2027-03-01' FROM generate_series(1, ?) n", [self::PROJECTS]);
        $db->executeStatement("INSERT INTO temps SELECT 'T' || lpad(c::text, 3, '0') || lpad(w::text, 3, '0') || s, 'C' || lpad(c::text, 3, '0'), 'PERF' || lpad((1 + (c * 7 + w * s) % ?)::text, 3, '0'), DATE '2022-01-17' + w * 7, 2.5, true FROM generate_series(1, ?) c, generate_series(0, ?) w, generate_series(1, 2) s", [self::PROJECTS, self::PEOPLE, self::WEEKS - 1]);
        $db->executeStatement("INSERT INTO reste_a_faire SELECT 'PERF' || lpad(p::text, 3, '0'), 'Lot ' || l, DATE '2022-01-17' + w * 7, 100 + (p * l) % 50, 'C001' FROM generate_series(1, ?) p, generate_series(1, 3) l, generate_series(0, ?) w", [self::PROJECTS, self::WEEKS - 1]);
        $db->executeStatement("INSERT INTO echeances SELECT 'PERF' || lpad(p::text, 3, '0'), 'Échéance ' || e, DATE '2022-01-17' + e * 150, 10000, CASE WHEN e < 8 THEN 'facturé' ELSE 'à facturer' END FROM generate_series(1, ?) p, generate_series(1, 12) e", [self::PROJECTS]);

        $rows = [];
        foreach (['collaborateurs', 'couts_profils', 'projets', 'temps', 'reste_a_faire', 'echeances'] as $table) {
            $count = $db->fetchOne('SELECT COUNT(*) FROM ' . $table);
            $rows[$table] = is_numeric($count) ? (int) $count : 0;
        }

        return $rows;
    }
}
