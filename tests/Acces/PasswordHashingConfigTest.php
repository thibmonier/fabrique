<?php

declare(strict_types=1);

namespace App\Tests\Acces;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Rule 11: Argon2id, 128 MiB, t >= 3, p = 1. The test environment uses cheaper settings, so the
 * production values are read from the configuration file itself.
 */
final class PasswordHashingConfigTest extends TestCase
{
    public function testProductionHasherIsArgon2idWith128MiBAndThreePasses(): void
    {
        $hasher = self::config('security', ['security', 'password_hashers', PasswordAuthenticatedUserInterface::class]);

        self::assertSame('argon2id', $hasher['algorithm'] ?? null);
        self::assertGreaterThanOrEqual(128 * 1024, $hasher['memory_cost'] ?? 0, 'memory_cost is in KiB');
        self::assertGreaterThanOrEqual(3, $hasher['time_cost'] ?? 0);
    }

    public function testNoCookieSettingWeakensTheSessionCookie(): void
    {
        $session = self::config('framework', ['framework', 'session']);

        self::assertTrue($session['cookie_httponly'] ?? false);
        self::assertSame('lax', $session['cookie_samesite'] ?? null);
        self::assertSame('auto', $session['cookie_secure'] ?? null);
    }

    /**
     * @param list<string> $path
     *
     * @return array<mixed>
     */
    private static function config(string $file, array $path): array
    {
        $node = Yaml::parseFile(dirname(__DIR__, 2) . '/config/packages/' . $file . '.yaml');
        foreach ($path as $key) {
            self::assertIsArray($node);
            self::assertArrayHasKey($key, $node);
            $node = $node[$key];
        }
        self::assertIsArray($node);

        return $node;
    }
}
