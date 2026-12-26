<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Pilotage\DatasetFacts;

/** The `staffing.huit_semaines` key of data/resultats_attendus.json, typed: written by hand, never produced by the application (US-013). */
final class ExpectedStaffing
{
    /** @return list<string> the Mondays of the eight weeks */
    public static function weeks(): array
    {
        return array_map(strval(...), array_keys(self::node('projets', 'P001')));
    }

    /** @return array{ferme: float, provisoire: float, besoin: float, non_couvert: float} */
    public static function week(string $projectId, string $week): array
    {
        $node = self::node('projets', $projectId, $week);

        return ['ferme' => self::number($node['ferme'] ?? null), 'provisoire' => self::number($node['provisoire'] ?? null), 'besoin' => self::number($node['besoin'] ?? null), 'non_couvert' => self::number($node['non_couvert'] ?? null)];
    }

    /**
     * @param string $profile "chef_C01", "chef_C02" or "directeur"
     *
     * @return array{non_couvert: float, absences: float}
     */
    public static function total(string $profile, string $week): array
    {
        $node = self::node('totaux', $profile, $week);

        return ['non_couvert' => self::number($node['non_couvert'] ?? null), 'absences' => self::number($node['absences'] ?? null)];
    }

    /**
     * People absent in the period but in no team of the profile's projects: they must not appear.
     *
     * @param string $profile "chef_C01" or "chef_C02"
     *
     * @return list<string>
     */
    public static function outsideScope(string $profile): array
    {
        return array_values(array_map(static fn(mixed $n): string => \is_string($n) ? $n : throw new \UnexpectedValueException('Nom attendu.'), self::node('absents_hors_perimetre', $profile)));
    }

    /** Days as the screen writes them, without trailing zeros: 16, 5,5. Written here, not borrowed from the application. */
    public static function days(float $days): string
    {
        return rtrim(rtrim(number_format($days, 2, ',', ''), '0'), ',');
    }

    /** @return array<array-key, mixed> */
    private static function node(string ...$path): array
    {
        $node = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach (['staffing', 'huit_semaines', ...$path] as $key) {
            $node = \is_array($node) ? ($node[$key] ?? null) : null;
        }

        return \is_array($node) ? $node : throw new \UnexpectedValueException('Section absente de resultats_attendus.json : staffing.huit_semaines.' . implode('.', $path));
    }

    private static function number(mixed $value): float
    {
        return \is_int($value) || \is_float($value) ? (float) $value : throw new \UnexpectedValueException('Nombre attendu dans resultats_attendus.json.');
    }
}
