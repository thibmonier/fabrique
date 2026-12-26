<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use App\Acces\Domain\Role;
use App\Acces\Security\UserProvisioner;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Base of the functional tests of US-008: the fictional dataset, three fictional accounts with a
 * random password per test (nothing secret in the repository), a clean journal and a clean
 * login rate limiter. Needs the migrated test database (see README).
 */
abstract class AccesWebTestCase extends WebTestCase
{
    protected const MANAGER_C01 = 'camille.roux@example.invalid';
    protected const MANAGER_C02 = 'hugo.lemaire@example.invalid';
    protected const DIRECTOR = 'directeur@example.invalid';

    /** Rows that data/projets.csv holds; fewer means another test class has written here. */
    private const EXPECTED_PROJECTS = 12;

    private static bool $datasetLoaded = false;

    protected KernelBrowser $client;
    protected string $password;
    protected MockClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2027-01-18 09:00:00');
        Clock::set($this->clock);
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->loadDatasetOnce();
        $this->resetState();
    }

    protected function tearDown(): void
    {
        Clock::set(new \Symfony\Component\Clock\NativeClock());
        parent::tearDown();
    }

    protected function apiLogin(string $email, ?string $password = null): void
    {
        $this->client->jsonRequest('POST', '/api/login', ['email' => $email, 'password' => $password ?? $this->password]);
    }

    protected function loginAs(string $email): void
    {
        $this->apiLogin($email);
        self::assertResponseIsSuccessful();
    }

    protected function logoutClient(): void
    {
        $this->client->getCookieJar()->clear();
    }

    /** @return array<mixed> */
    protected function json(): array
    {
        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * The calculated status of the last single-project answer (GET /api/projets/{id}).
     *
     * @return array<string, mixed>
     */
    protected function statusPayload(): array
    {
        $indicators = $this->json()['indicateurs'] ?? null;
        $status = \is_array($indicators) ? ($indicators['statut_calcule'] ?? null) : null;
        self::assertIsArray($status, 'the answer carries no calculated status');

        return array_filter($status, \is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * One field of every reason of a list of the calculated status ("motifs", "relances", ...).
     *
     * @param array<string, mixed> $status
     *
     * @return list<mixed>
     */
    protected static function reasonField(array $status, string $list, string $field): array
    {
        $reasons = $status[$list] ?? null;
        self::assertIsArray($reasons);

        return array_values(array_map(static fn(mixed $r): mixed => \is_array($r) ? ($r[$field] ?? null) : null, $reasons));
    }

    protected static function text(mixed $value): string
    {
        self::assertIsString($value);

        return $value;
    }

    protected static function textOrNull(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }

    /** Number of rows a query returns for its first column, as an integer. */
    protected function rowCount(string $sql): int
    {
        $count = $this->connection()->fetchOne($sql);
        self::assertIsNumeric($count);

        return (int) $count;
    }

    protected function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    /**
     * Reloads the fixture dataset whenever it is not intact.
     *
     * Loading it once per process was not enough: another test class may legitimately write to the
     * fixture tables -- the import tests of US-003 do -- which left these tests reading whatever
     * the previous class had put there. Rule 07 asks every test to own its data, so the guard is
     * the state of the data, not a flag.
     */
    private function loadDatasetOnce(): void
    {
        if (self::$datasetLoaded && $this->fixtureIsIntact()) {
            return;
        }
        $tester = new CommandTester((new Application(self::bootKernel()))->find('app:dataset:load'));
        $tester->execute([]);
        self::$datasetLoaded = true;
    }

    private function fixtureIsIntact(): bool
    {
        $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM projets');

        return \is_numeric($count) && self::EXPECTED_PROJECTS === (int) $count;
    }

    private function resetState(): void
    {
        $this->connection()->executeStatement('TRUNCATE journal_acces, utilisateurs RESTART IDENTITY');
        $pool = self::getContainer()->get('cache.rate_limiter');
        $pool->clear();
        $this->password = bin2hex(random_bytes(12));
        $provisioner = self::getContainer()->get(UserProvisioner::class);
        $provisioner->create('U01', self::MANAGER_C01, 'Camille Roux', Role::ChefDeProjet, 'C01', $this->password);
        $provisioner->create('U02', self::MANAGER_C02, 'Hugo Lemaire', Role::ChefDeProjet, 'C02', $this->password);
        $provisioner->create('U09', self::DIRECTOR, 'Direction (compte fictif)', Role::Directeur, null, $this->password);
    }
}
