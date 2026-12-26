<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Pilotage\DatasetFacts;

/** The `liste_projets` key of data/resultats_attendus.json, typed: written by hand, never produced by the application (US-009). */
final class ExpectedProjectList
{
    /**
     * @param string $profile "chef_C01" or "directeur"
     * @param string $sort    "derive" or "jalon"
     *
     * @return list<string> the project ids, in the expected order
     */
    public static function order(string $profile, string $sort): array
    {
        $ids = self::node('liste_projets', $profile, 'ordre_' . $sort);

        return array_values(array_map(self::text(...), $ids));
    }

    /** @return array{derive: string, marge_vendue: string, sante: string, jalon: string} */
    public static function display(string $projectId): array
    {
        $shown = self::node('liste_projets', 'affichage', $projectId);

        return [
            'derive' => self::text($shown['derive'] ?? null),
            'marge_vendue' => self::text($shown['marge_vendue'] ?? null),
            'sante' => self::text($shown['sante'] ?? null),
            'jalon' => self::text($shown['jalon'] ?? null),
        ];
    }

    /** @return list<string> */
    public static function displayedProjects(): array
    {
        return array_map(strval(...), array_keys(self::node('liste_projets', 'affichage')));
    }

    /** @return array{projet: string, derive: string, sante: string} */
    public static function soldDaysAtZero(): array
    {
        $case = self::node('liste_projets', 'jours_vendus_a_zero');

        return ['projet' => self::text($case['projet'] ?? null), 'derive' => self::text($case['derive'] ?? null), 'sante' => self::text($case['sante'] ?? null)];
    }

    /** @return array<array-key, mixed> */
    private static function node(string ...$path): array
    {
        $node = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            $node = \is_array($node) ? ($node[$key] ?? null) : null;
        }

        return \is_array($node) ? $node : throw new \UnexpectedValueException('Section absente de resultats_attendus.json : ' . implode('.', $path));
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu dans resultats_attendus.json.');
    }
}
