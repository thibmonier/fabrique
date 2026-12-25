#!/usr/bin/env bash
# Version watch, step 1: collect the facts and print ONE JSON document on stdout.
#
# Runs inside the project's Docker image only (docker compose exec -T app sh Tools/veille/releve.sh):
# the point is to measure the controlled environment, not whatever is installed on a laptop.
# Uses only what the image already ships (ADR-08): composer, bin/console, curl. No new tool.
#
# A step that fails does not abort the run: it is reported under "erreurs" so that the
# analysis can say "not checked" instead of silently reporting "nothing to flag".
set -uo pipefail

if [ ! -f /.dockerenv ]; then
    echo "Ce relevé doit tourner dans Docker (docker compose exec -T app bash Tools/veille/releve.sh)." >&2
    exit 2
fi

cd "$(dirname "$0")/../.." || exit 2
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

# run <name> <command...>: keep stdout, stderr and exit code apart, never abort.
run() {
    local name="$1"
    shift
    "$@" >"$tmp/$name.json" 2>"$tmp/$name.err"
    echo "$?" >"$tmp/$name.rc"
}

# shortcut: only the first 100 tags (most recently pushed) of the registry are read; widen if the
# newest php/frankenphp pair ever falls outside that page.
hub_url='https://hub.docker.com/v2/repositories/dunglas/frankenphp/tags?name=-trixie&page_size=100&ordering=last_updated'

# composer audit exits 1 when it finds advisories: that is a result, not a failure.
run outdated composer outdated --direct --locked --format=json
run audit composer audit --locked --format=json
run importmap_outdated php bin/console importmap:outdated --format=json
run importmap_audit php bin/console importmap:audit --format=json
run hub curl -fsS --max-time 30 "$hub_url"

# The PHP requirement of the NEWEST release of each outdated package, to judge PHP 8.6 support.
php /dev/stdin "$tmp" <<'PHP' | while read -r name latest; do
<?php
$o = json_decode((string) file_get_contents($argv[1] . '/outdated.json'), true);
foreach (($o['locked'] ?? $o['installed'] ?? []) as $p) {
    if (isset($p['name'], $p['latest'])) {
        echo $p['name'], ' ', $p['latest'], "\n";
    }
}
PHP
    safe="${name//\//__}"
    run "show_$safe" composer show --available "$name" "$latest" --format=json
done

php /dev/stdin "$tmp" <<'PHP'
<?php
declare(strict_types=1);

$dir = $argv[1];
$errors = [];

$read = static function (string $name) use ($dir, &$errors): mixed {
    $raw = (string) @file_get_contents("$dir/$name.json");
    $data = json_decode($raw, true);
    if ($data === null) {
        $errors[] = sprintf('%s : sortie illisible (%s)', $name, trim((string) @file_get_contents("$dir/$name.err")) ?: 'vide');
    }

    return $data;
};

$composerJson = json_decode((string) file_get_contents('composer.json'), true);
$declared = array_merge($composerJson['require'] ?? [], $composerJson['require-dev'] ?? []);

$requires = [];
foreach (glob("$dir/show_*.json") ?: [] as $file) {
    $show = json_decode((string) file_get_contents($file), true);
    $name = str_replace('__', '/', substr(basename($file, '.json'), 5));
    // null = the release declares no PHP constraint; absent key = could not be read.
    $requires[$name] = is_array($show) ? ($show['requires']['php'] ?? null) : false;
    if (!is_array($show)) {
        $errors[] = sprintf('%s : exigence PHP de la dernière version illisible', $name);
        unset($requires[$name]);
    }
}

$tags = [];
$hub = $read('hub');
foreach (($hub['results'] ?? []) as $result) {
    $tags[] = $result['name'];
}

preg_match('/^ARG FRANKENPHP_TAG=(\S+)$/m', (string) file_get_contents('Dockerfile'), $m);

echo json_encode([
    'genere_le' => gmdate('Y-m-d\TH:i:s\Z'),
    'php_cible' => '8.6',
    'composer' => [
        'outdated' => $read('outdated'),
        'audit' => $read('audit'),
        'declare' => $declared,
        'exigences_php' => $requires,
    ],
    'importmap' => [
        'outdated' => $read('importmap_outdated'),
        'audit' => $read('importmap_audit'),
    ],
    // No package.json in this repository: front dependencies live in importmap.php, audited above.
    'npm' => null,
    'image' => ['nom' => 'dunglas/frankenphp', 'actuelle' => $m[1] ?? null, 'publiees' => $tags],
    'erreurs' => $errors,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
PHP
