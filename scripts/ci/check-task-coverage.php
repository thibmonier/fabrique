<?php

declare(strict_types=1);

/**
 * Fails when an acceptance scenario of a story in the current sprint is covered by no task.
 *
 * The Sprint Ready gate checks that a story has at least one task; it never checks that the
 * tasks cover the story's acceptance criteria. US-004 was declared done against its tasks and
 * not against its criteria while that gate scored 100/100, so this check exists to make the
 * rule hold without anyone remembering it.
 *
 * Usage: php check-task-coverage.php [sprint-folder]
 * Without an argument it reads the current sprint from .bmad/sprint-status.yaml.
 */

use Symfony\Component\Yaml\Yaml;

require __DIR__ . '/../../vendor/autoload.php';

$root = \dirname(__DIR__, 2);
$status = Yaml::parseFile($root . '/.bmad/sprint-status.yaml');
$metadata = \is_array($status) && \is_array($status['metadata'] ?? null) ? $status['metadata'] : [];

$sprintId = $argv[1] ?? ($metadata['sprint_id'] ?? null);
if (!\is_string($sprintId) || '' === $sprintId) {
    fwrite(STDERR, "Échec : aucun sprint courant dans .bmad/sprint-status.yaml.\n");
    exit(2);
}

$tasksDir = $root . '/project-management/sprints/' . $sprintId . '/tasks';
if (!is_dir($tasksDir)) {
    fwrite(STDERR, sprintf("Échec : le sprint %s n'a pas de dossier de tâches (%s).\n", $sprintId, $tasksDir));
    exit(2);
}

// The sprint's stories are the ones its task files claim in their header, never the live
// `stories` list: a story of an earlier sprint can still sit there, and a task's prose may
// mention another story's id without covering it.
$stories = [];
$covered = '';
foreach (glob($tasksDir . '/TASK-*.md') ?: [] as $file) {
    $task = (string) file_get_contents($file);
    $covered .= $task;
    if (preg_match('/^\| User story \| (US-\d+) \|/mu', $task, $m)) {
        $stories[$m[1]] = true;
    }
}
$stories = array_keys($stories);
sort($stories);

$missing = [];
$checked = 0;
foreach ($stories as $id) {
    $files = glob($root . '/project-management/backlog/user-stories/' . $id . '-*.md') ?: [];
    if ([] === $files) {
        fwrite(STDERR, sprintf("Échec : les tâches citent %s, dont la fiche est introuvable.\n", $id));

        exit(2);
    }
    $story = (string) file_get_contents($files[0]);
    if (!preg_match_all('/^\s*Scénario\s*:\s*(.+?)\s*$/mu', $story, $m)) {
        fwrite(STDERR, sprintf("Échec : %s ne porte aucun scénario Gherkin.\n", $id));

        exit(2);
    }
    foreach ($m[1] as $scenario) {
        ++$checked;
        if (!str_contains($covered, $scenario)) {
            $missing[] = sprintf('%s — %s', $id, $scenario);
        }
    }
}

if (0 === $checked) {
    fwrite(STDERR, sprintf("Échec : aucun scénario d'acceptation trouvé pour le sprint %s.\n", $sprintId));
    exit(2);
}

if ([] !== $missing) {
    fwrite(STDERR, sprintf("Échec : %d scénario(s) d'acceptation ne sont couverts par aucune tâche du sprint %s.\n\n", \count($missing), $sprintId));
    foreach ($missing as $one) {
        fwrite(STDERR, '  - ' . $one . "\n");
    }
    fwrite(STDERR, "\nChaque fiche de tâche porte une section « Scénarios d'acceptation couverts ».\n");
    fwrite(STDERR, "Ajoutez la ou les tâches manquantes, ou nommez-y le scénario qu'elles couvrent.\n");
    fwrite(STDERR, "Un scénario sans tâche est une story terminée au regard de ses tâches, pas de ses critères.\n");

    exit(1);
}

printf("Les %d scénarios d'acceptation du sprint %s sont couverts par au moins une tâche.\n", $checked, $sprintId);

exit(0);
