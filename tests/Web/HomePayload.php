<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Pilotage\DatasetFacts;

/**
 * Typed reading of GET /api/accueil/chef-de-projet and of the oracle, shared by the tests of the
 * manager's home (US-023). PHPStan reads the decoded JSON as mixed; each accessor says what it
 * asserts before narrowing, so a malformed answer fails the test instead of the type check.
 *
 * @phpstan-require-extends \App\Tests\Acces\AccesWebTestCase
 */
trait HomePayload
{
    private const HOME_API = '/api/accueil/chef-de-projet';

    /** @return array<string, mixed> */
    private function homeBody(): array
    {
        return self::stringKeys($this->json());
    }

    /** @return list<array<string, mixed>> the alerts shown, in the order of the answer */
    private function homeAlerts(): array
    {
        return self::rows(self::stringKeys(self::arrayOf($this->homeBody()['alertes'] ?? null))['membres'] ?? null);
    }

    /** @return array<string, mixed> total, masquees and liste */
    private function homeAlertTotals(): array
    {
        return self::stringKeys(self::arrayOf($this->homeBody()['alertes'] ?? null));
    }

    /** @return list<array<string, mixed>> */
    private function homeTodo(): array
    {
        return self::rows($this->homeBody()['a_faire'] ?? null);
    }

    /** @return list<array<string, mixed>> */
    private function homeFigures(): array
    {
        return self::rows($this->homeBody()['indicateurs'] ?? null);
    }

    /** @param array<string, mixed> $row */
    private static function actionPath(array $row): string
    {
        return self::text(self::stringKeys(self::arrayOf($row['action'] ?? null))['chemin'] ?? null);
    }

    private static function number(mixed $value): float
    {
        self::assertIsNumeric($value);

        return (float) $value;
    }

    /** @return array<mixed> */
    private static function arrayOf(mixed $value): array
    {
        self::assertIsArray($value);

        return $value;
    }

    /**
     * @param array<mixed> $value
     *
     * @return array<string, mixed>
     */
    private static function stringKeys(array $value): array
    {
        return array_filter($value, \is_string(...), ARRAY_FILTER_USE_KEY);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $value): array
    {
        return array_values(array_map(static fn(mixed $row): array => self::stringKeys(self::arrayOf($row)), self::arrayOf($value)));
    }

    /** @return array<string, array<string, mixed>> the `projets` of data/resultats_attendus.json */
    private static function oracleProjects(): array
    {
        return array_map(static fn(mixed $project): array => self::stringKeys(self::arrayOf($project)), self::stringKeys(self::arrayOf(self::oracle()['projets'] ?? null)));
    }

    /** @return array<string, mixed> the thresholds of the status, as written by hand in the oracle */
    private static function oracleThresholds(): array
    {
        return self::stringKeys(self::arrayOf(self::stringKeys(self::arrayOf(self::oracle()['statut'] ?? null))['seuils'] ?? null));
    }

    /** @return array<string, mixed> */
    private static function oracle(): array
    {
        return self::stringKeys(self::arrayOf(json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR)));
    }

    private static function threshold(string $criterion, string $level): float
    {
        return self::number(self::stringKeys(self::arrayOf(self::oracleThresholds()[$criterion] ?? null))[$level] ?? null);
    }
}
