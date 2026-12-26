<?php

declare(strict_types=1);

namespace App\Tests\Pilotage;

use App\Pilotage\Status;
use App\Pilotage\StatusThresholds;

/**
 * data/resultats_attendus.json, typed: every expected value of the status tests is read here and
 * nowhere is written in a test (CLAUDE.md, "Façon de travailler").
 */
final class ReferenceResults
{
    /** @return array<array-key, mixed> */
    private static function section(string ...$path): array
    {
        $node = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            $node = \is_array($node) ? ($node[$key] ?? null) : null;
        }

        return \is_array($node) ? $node : throw new \UnexpectedValueException('Section absente de resultats_attendus.json : ' . implode('.', $path));
    }

    /**
     * The remaining-work scenarios of US-011 (data/resultats_attendus.json, "reste_a_faire").
     *
     */
    public static function remainingWork(string ...$path): ExpectedValues
    {
        return new ExpectedValues(self::section('reste_a_faire', ...$path));
    }

    /** The reference date of the dataset, as written in the file. */
    public static function date(): string
    {
        $root = json_decode((string) file_get_contents(DatasetFacts::dataPath() . '/resultats_attendus.json'), true, 512, JSON_THROW_ON_ERROR);

        return \is_array($root) && \is_string($root['date_reference'] ?? null) ? $root['date_reference'] : throw new \UnexpectedValueException('date_reference');
    }

    public static function thresholds(): StatusThresholds
    {
        return StatusThresholds::fromArray(self::thresholdValues());
    }

    /** @return array<array-key, mixed> */
    public static function thresholdValues(): array
    {
        return self::section('statut', 'seuils');
    }

    /** @return array<string, string> project id => expected health ("vert", "orange", "rouge") */
    public static function health(): array
    {
        $health = [];
        foreach (self::section('projets') as $id => $project) {
            $health[(string) $id] = \is_array($project) && \is_string($project['sante'] ?? null) ? $project['sante'] : throw new \UnexpectedValueException('sante');
        }

        return $health;
    }

    public static function lateInvoicingDays(string $projectId): int
    {
        $project = self::section('projets')[$projectId] ?? null;

        return \is_array($project) && \is_int($project['retard_facturation_jours'] ?? null) ? $project['retard_facturation_jours'] : throw new \UnexpectedValueException($projectId);
    }

    /**
     * One expected status per bound of a criterion. "value" is the measured figure in the unit of
     * the criterion; "sold" is only given by the consumed-above-sold cases.
     *
     * @return list<array{value: string, sold: string, expected: Status}>
     */
    public static function cases(string $criterion): array
    {
        $cases = [];
        foreach (self::section('statut', 'criteres', $criterion, 'cas') as $case) {
            if (!\is_array($case)) {
                throw new \UnexpectedValueException($criterion);
            }
            $cases[] = ['value' => self::text($case['valeur'] ?? $case['consomme'] ?? null), 'sold' => self::text($case['vendu'] ?? ''), 'expected' => Status::from(self::text($case['attendu'] ?? null))];
        }

        return $cases;
    }

    /** @return array<string, ?string> the criterion that sets the status of each edge-case project, null when none does */
    public static function edgeCaseTriggers(): array
    {
        $triggers = [];
        foreach (self::section('statut', 'declencheurs_cas_limites') as $id => $key) {
            $triggers[(string) $id] = \is_string($key) ? $key : null;
        }

        return $triggers;
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) || \is_int($value) || \is_float($value) ? (string) $value : throw new \UnexpectedValueException('Valeur attendue de type texte ou nombre.');
    }
}
