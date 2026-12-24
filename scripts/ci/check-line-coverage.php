<?php

declare(strict_types=1);

/**
 * Fails when overall line coverage, read from a Clover report, is below the threshold.
 * Usage: php check-line-coverage.php <clover.xml> <min-percent>
 */
if ($argc !== 3) {
    fwrite(STDERR, "Usage : php check-line-coverage.php <clover.xml> <seuil-en-pourcent>\n");
    exit(2);
}

$clover = simplexml_load_file($argv[1]);
$metrics = $clover === false ? null : $clover->project->metrics;

if ($metrics === null) {
    fwrite(STDERR, "Rapport de couverture illisible : {$argv[1]}\n");
    exit(2);
}

$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$percent = $statements === 0 ? 100.0 : 100 * $covered / $statements;
$threshold = (float) $argv[2];

printf("Couverture des lignes : %.2f %% (seuil %.2f %%)\n", $percent, $threshold);
exit($percent >= $threshold ? 0 : 1);
