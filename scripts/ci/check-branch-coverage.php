<?php

declare(strict_types=1);

/**
 * Fails when branch coverage of the files under a source sub-path (the calculation code,
 * src/Pilotage) is below the threshold. Reads PHPUnit's --coverage-php report, which is the
 * only format that keeps branch data (Clover has none). Needs Xdebug in coverage mode.
 *
 * Usage: php check-branch-coverage.php <coverage.php> <sub-path> <min-percent>
 * An empty set of files passes, and says so: the check then has nothing to measure yet.
 */
if ($argc !== 4) {
    fwrite(STDERR, "Usage : php check-branch-coverage.php <coverage.php> <sous-chemin> <seuil-en-pourcent>\n");
    exit(2);
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';

[, $report, $subPath, $threshold] = $argv;
$content = require $report;
$data = $content['codeCoverage'] ?? null;
$basePath = (string) ($content['basePath'] ?? '');
$prefix = dirname(__DIR__, 2) . '/' . trim($subPath, '/') . '/';

if (!$data instanceof SebastianBergmann\CodeCoverage\Data\ProcessedCodeCoverageData) {
    fwrite(STDERR, "Rapport de couverture illisible : {$report}\n");
    exit(2);
}

$total = 0;
$covered = 0;
foreach ($data->functionCoverage() as $file => $functions) {
    if (!str_starts_with($basePath . '/' . $file, $prefix)) {
        continue;
    }
    foreach ($functions as $function) {
        foreach ($function->branches as $branch) {
            ++$total;
            $covered += $branch->hit === [] ? 0 : 1;
        }
    }
}

if ($total === 0) {
    printf("Couverture des branches de %s : aucune branche à mesurer (aucun fichier), contrôle satisfait par un ensemble vide.\n", $subPath);
    exit(0);
}

$percent = 100 * $covered / $total;
printf("Couverture des branches de %s : %.2f %% (%d/%d, seuil %.2f %%)\n", $subPath, $percent, $covered, $total, (float) $threshold);
exit($percent >= (float) $threshold ? 0 : 1);
