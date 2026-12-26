<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * US-009 / TASK-077, NFR-004: the scope of the list of projects is a right, checked on the screen
 * and in the API alike. C01 owns P001 to P004, C02 owns P005 to P007, the director sees the twelve.
 * Nothing outside the scope leaks through the sort, the search or the count.
 */
final class ProjectListAccessTest extends AccesWebTestCase
{
    private const SCOPES = [
        self::MANAGER_C01 => ['P001', 'P002', 'P003', 'P004'],
        self::MANAGER_C02 => ['P005', 'P006', 'P007'],
    ];

    /** @return iterable<string, array{string, int}> */
    public static function actors(): iterable
    {
        yield 'C01' => [self::MANAGER_C01, 4];
        yield 'C02' => [self::MANAGER_C02, 3];
        yield 'director' => [self::DIRECTOR, 12];
    }

    #[DataProvider('actors')]
    public function testTheScreenListsExactlyTheProjectsOfTheProfile(string $email, int $count): void
    {
        $this->loginAs($email);

        foreach (['derive', 'jalon'] as $sort) {
            $crawler = $this->client->request('GET', '/projets?tri=' . $sort);
            $ids = array_map(static fn(mixed $v): string => \is_string($v) ? $v : '', $crawler->filter('tbody tr[data-project]')->extract(['data-project']));
            self::assertCount($count, $ids, "screen, sort $sort");
            self::assertSame($this->scope($email), $this->sorted($ids), "screen, sort $sort");
        }
    }

    #[DataProvider('actors')]
    public function testTheApiListsExactlyTheProjectsOfTheProfileAndCountsOnlyThem(string $email, int $count): void
    {
        $this->loginAs($email);

        foreach (['derive', 'jalon'] as $sort) {
            $this->client->request('GET', '/api/projets?par_page=100&tri=' . $sort);
            $json = $this->json();
            $ids = self::ids($json['membres'] ?? null);
            self::assertSame($count, $json['total'], "API count, sort $sort");
            self::assertSame($this->scope($email), $this->sorted($ids), "API, sort $sort");
        }
    }

    public function testAnotherManagersProjectDoesNotLeakThroughTheSearchOrTheSortOfEitherChannel(): void
    {
        $this->loginAs(self::MANAGER_C01);

        $this->client->request('GET', '/api/projets?tri=jalon&q=logistique');
        $api = $this->json();
        $screen = (string) $this->client->request('GET', '/projets?tri=jalon&q=logistique')->filter('main')->text();

        self::assertSame(0, $api['total']);
        self::assertStringNotContainsString('API logistique', $screen);
        self::assertStringNotContainsString('Transports Kerdoan', $screen);
    }

    /** @return iterable<string, array{string}> */
    public static function channels(): iterable
    {
        yield 'screen' => ['/projets'];
        yield 'API' => ['/api/projets'];
    }

    #[DataProvider('channels')]
    public function testAnonymousVisitorGetsNoList(string $path): void
    {
        $this->client->request('GET', $path);

        self::assertContains($this->client->getResponse()->getStatusCode(), [302, 401]);
        self::assertStringNotContainsString('Portail adhérents', (string) $this->client->getResponse()->getContent());
    }

    /** @return list<string> */
    private function scope(string $email): array
    {
        return self::SCOPES[$email] ?? $this->sorted(['P001', 'P002', 'P003', 'P004', 'P005', 'P006', 'P007', 'P008', 'P009', 'P010', 'P011', 'P012']);
    }

    /** @return list<string> */
    private static function ids(mixed $members): array
    {
        self::assertIsArray($members);

        return array_values(array_map(static fn(mixed $m): string => \is_array($m) && \is_string($m['id'] ?? null) ? $m['id'] : '', $members));
    }

    /**
     * @param array<array-key, string> $ids
     *
     * @return list<string>
     */
    private function sorted(array $ids): array
    {
        $ids = array_values($ids);
        sort($ids);

        return $ids;
    }
}
