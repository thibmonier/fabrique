<?php

declare(strict_types=1);

/**
 * Fails when a story that carries a screen reaches ready-for-dev without naming an existing mockup,
 * or when docs/04's screen table names a mockup that is not on disk.
 *
 * Four screens of sprint 3 were coded with no mockup at all, and a fifth was coded against the wrong
 * one because a task file of mine pointed elsewhere than the story did. The Product Owner made
 * "mockup before code" a project rule on 2026-12-27; this check is what holds it, since the sprint
 * showed four times over that what nobody verifies ends up missing.
 *
 * Definition of Ready: a story carrying a screen does not reach ready-for-dev without its mockup.
 * The check therefore looks at ready-for-dev and every status beyond it, never at backlog.
 *
 * Usage: php check-mockup-coverage.php
 */

use Symfony\Component\Yaml\Yaml;

require __DIR__ . '/../../vendor/autoload.php';

$root = \dirname(__DIR__, 2);

/**
 * Screens that carry no mockup and are knowingly exempt, each with the reason and the date the
 * Product Owner recorded it. An exemption is debt made visible, not an excuse: removing a line
 * here is how the debt gets paid.
 */
const EXEMPT = [
    'US-001' => '2026-12-27 — page de santé, écran technique sans identité visuelle',
    'US-003' => '2026-12-27 — écran d\'import livré au sprint 1, avant la règle ; maquette à faire',
    'US-004' => '2026-12-27 — rapport d\'anomalies livré au sprint 2, avant la règle ; maquette à faire',
    'US-005' => '2026-12-27 — enrichit la fiche projet, dont la maquette existe (fiche-projet.html)',
    'US-006' => '2026-12-27 — enrichit la fiche projet, dont la maquette existe (fiche-projet.html)',
    'US-007' => '2026-12-27 — enrichit la fiche projet et la liste, dont les maquettes existent',
    'US-008' => '2026-12-27 — écran de connexion livré au sprint 1, avant la règle ; maquette à faire',
    'US-016' => '2026-12-27 — bascule de thème, décision datée du 26/12 dans docs/04',
    'US-017' => '2026-12-27 — palette de graphiques, porte sur theme.css et non sur un écran',
    'US-034' => '2026-12-27 — parité écran/API, aucun écran propre',
];

$status = Yaml::parseFile($root . '/.bmad/sprint-status.yaml');
$stories = \is_array($status) && \is_array($status['stories'] ?? null) ? $status['stories'] : [];
if ([] === $stories) {
    fwrite(STDERR, "Échec : aucune story dans .bmad/sprint-status.yaml.\n");

    exit(2);
}

// backlog is deliberately out: the rule blocks the passage to ready-for-dev, not the writing of a story.
$beyondReady = ['ready-for-dev', 'in-progress', 'review', 'done'];

$missing = [];
$absent = [];
$checked = 0;

foreach ($stories as $id => $story) {
    if (!\is_string($id) || !\is_array($story) || !\in_array($story['status'] ?? '', $beyondReady, true)) {
        continue;
    }

    $files = glob($root . '/project-management/backlog/user-stories/' . $id . '-*.md') ?: [];
    if ([] === $files) {
        continue;
    }

    $text = (string) file_get_contents($files[0]);
    if (!preg_match('/^## Critères par couche\n(.*?)^## /smu', $text, $block)) {
        continue;
    }

    $interface = '';
    foreach (explode("\n", $block[1]) as $line) {
        if (preg_match('/^\|\s*(?:Interface|Écran|UI)\s*\|([^|]*)\|/u', $line, $cell)) {
            $interface = trim($cell[1]);

            break;
        }
    }

    // No interface row, or an explicit "Aucune": the story carries no screen.
    if ('' === $interface || 0 === stripos($interface, 'aucune')) {
        continue;
    }

    ++$checked;
    if (isset(EXEMPT[$id])) {
        continue;
    }

    preg_match_all('/[a-z0-9-]+\.html/u', $interface, $named);
    if ([] === $named[0]) {
        $missing[] = sprintf('%s — « %s »', $id, $interface);

        continue;
    }

    // A criterion may cite several files — the reference and where it came from. The rule asks for
    // one screen in two themes, so one complete pair is enough; naming only incomplete ones is not.
    $complete = false;
    foreach ($named[0] as $mockup) {
        $light = $root . '/design/maquettes/' . $mockup;
        if (str_ends_with($mockup, '-sombre.html')) {
            $light = substr($light, 0, -\strlen('-sombre.html')) . '.html';
        }
        if (is_file($light) && is_file(substr($light, 0, -5) . '-sombre.html')) {
            $complete = true;

            break;
        }
    }

    if (!$complete) {
        $absent[] = sprintf('%s — %s : aucune paire claire + sombre complète', $id, implode(', ', $named[0]));
    }
}

// Every mockup the specification's screen table names must be on disk: the table is the inventory
// that docs/04 lacked, and an inventory nobody checks is a list of intentions.
$design = (string) file_get_contents($root . '/docs/04-design-system.md');
if (preg_match('/^### Écran, maquette, story\n(.*?)^### /smu', $design, $table)) {
    // A row that says "absente" states a known gap rather than claiming a file: that is the
    // inventory doing its job, so it is read and not treated as a broken reference.
    $lines = array_filter(
        explode("\n", $table[1]),
        static fn(string $line): bool => !str_contains($line, 'absente'),
    );
    preg_match_all('/`([a-z0-9-]+\.html)`(\s*\+\s*`?-sombre`?)?/u', implode("\n", $lines), $rows, PREG_SET_ORDER);
    foreach ($rows as $row) {
        $one = $root . '/design/maquettes/' . $row[1];
        if (!is_file($one)) {
            $absent[] = sprintf('docs/04 — %s', $row[1]);
        }
        if (isset($row[2]) && '' !== trim($row[2])) {
            $dark = substr($one, 0, -5) . '-sombre.html';
            if (!is_file($dark)) {
                $absent[] = sprintf('docs/04 — %s', basename($dark));
            }
        }
    }
}

if ([] !== $missing || [] !== $absent) {
    fwrite(STDERR, "Échec : la règle « maquette avant code » n'est pas tenue.\n\n");
    foreach ($missing as $one) {
        fwrite(STDERR, '  Aucune maquette nommée : ' . $one . "\n");
    }
    foreach ($absent as $one) {
        fwrite(STDERR, '  Maquette nommée mais absente : ' . $one . "\n");
    }
    fwrite(STDERR, "\nUn écran existe d'abord en maquette, en thème clair et sombre (docs/04).\n");
    fwrite(STDERR, "Nommez le fichier dans le critère d'interface de la story, ou inscrivez une\n");
    fwrite(STDERR, "dérogation datée dans EXEMPT, en disant pourquoi.\n");

    exit(1);
}

printf("Les %d stories portant un écran nomment une maquette qui existe, ou une dérogation datée.\n", $checked);

exit(0);
