<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Pilotage\DatasetFacts;

/** The `echeancier` key of data/resultats_attendus.json, typed: written by hand, never produced by the application (US-012). */
final class ExpectedBilling
{
    /** @return list<array{libelle: string, date: string, montant: string, etat: string}> in the order of the due dates */
    public static function schedule(string $projectId): array
    {
        return array_values(array_map(static fn(mixed $row): array => [
            'libelle' => self::text(self::field($row, 'libelle')),
            'date' => self::text(self::field($row, 'date')),
            'montant' => self::text(self::field($row, 'montant')),
            'etat' => self::text(self::field($row, 'etat')),
        ], self::node('echeancier', 'echeances', $projectId)));
    }

    /** The word on screen of a stored state: "facturé" is written "Facturée". */
    public static function stateWord(string $state): string
    {
        return self::text(self::node('echeancier', 'etats')[$state] ?? null);
    }

    /** @return array{valeur: float, affiche: string} */
    public static function remaining(string $projectId): array
    {
        return self::amount('reste_a_facturer', $projectId);
    }

    /** @return array{valeur: float, affiche: string} */
    public static function advance(string $projectId): array
    {
        return self::amount('facture_d_avance', $projectId);
    }

    /** @return list<array{projet: string, ca_produit: int, facture: int, reste: int, avance: int}> amounts in cents */
    public static function balances(): array
    {
        return array_values(array_map(static fn(mixed $case): array => [
            'projet' => self::text(self::field($case, 'projet')),
            'ca_produit' => self::int(self::field($case, 'ca_produit')),
            'facture' => self::int(self::field($case, 'facture')),
            'reste' => self::int(self::field($case, 'reste')),
            'avance' => self::int(self::field($case, 'avance')),
        ], self::node('echeancier', 'solde', 'cas')));
    }

    /** @return array{projet: string, libelle: string} the one due date whose date the late-invoice cases move */
    public static function lateInstalment(): array
    {
        $node = self::node('echeancier', 'retard', 'echeance');

        return ['projet' => self::text($node['projet'] ?? null), 'libelle' => self::text($node['libelle'] ?? null)];
    }

    /** @return array{jours: int, date_prevue: string, attendu: string, seuil: int, texte: string} */
    public static function lateCase(int $days): array
    {
        foreach (self::node('echeancier', 'retard', 'cas') as $case) {
            if (self::int(self::field($case, 'jours')) === $days) {
                return [
                    'jours' => $days,
                    'date_prevue' => self::text(self::field($case, 'date_prevue')),
                    'attendu' => self::text(self::field($case, 'attendu')),
                    'seuil' => self::int(self::field($case, 'seuil')),
                    'texte' => self::text(self::field($case, 'texte')),
                ];
            }
        }
        throw new \UnexpectedValueException("Aucun cas de retard de $days jours dans resultats_attendus.json.");
    }

    /** @return list<array{jours: int, attendu: string}> the borders of the criterion, written once for the status tests (`statut.criteres`) */
    public static function criterionBorders(): array
    {
        return array_values(array_map(static fn(mixed $case): array => [
            'jours' => (int) self::text(self::field($case, 'valeur')),
            'attendu' => self::text(self::field($case, 'attendu')),
        ], self::node('statut', 'criteres', 'echeance_non_facturee', 'cas')));
    }

    /** @return array{projet: string, message: string} */
    public static function noSchedule(): array
    {
        $node = self::node('echeancier', 'sans_echeance');

        return ['projet' => self::text($node['projet'] ?? null), 'message' => self::text($node['message'] ?? null)];
    }

    /** @return array{valeur: float, affiche: string} */
    private static function amount(string $key, string $projectId): array
    {
        $node = self::node('echeancier', $key, $projectId);
        $value = $node['valeur'] ?? null;

        return ['valeur' => \is_float($value) || \is_int($value) ? (float) $value : throw new \UnexpectedValueException('Montant attendu.'), 'affiche' => self::text($node['affiche'] ?? null)];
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

    private static function field(mixed $row, string $key): mixed
    {
        return \is_array($row) ? ($row[$key] ?? null) : null;
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw new \UnexpectedValueException('Texte attendu dans resultats_attendus.json.');
    }

    private static function int(mixed $value): int
    {
        return \is_int($value) ? $value : throw new \UnexpectedValueException('Entier attendu dans resultats_attendus.json.');
    }
}
