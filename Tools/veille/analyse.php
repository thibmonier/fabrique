<?php

declare(strict_types=1);

// Version watch, step 2: classify the findings of releve.sh.
//
// Usage: php Tools/veille/analyse.php [--format=markdown|json] < releve.json
//
// It classifies and explains; it never runs an update (the decision stays human) and never
// touches the network: everything it needs is in the relevé, which is what makes it testable
// on a frozen sample.
//
// markdown: the issue body on stdout; NOTHING on stdout when there is nothing to report,
//           the reason goes to stderr. json: always a document, possibly empty.
// A zero-byte or invalid input is a failed collector, not an empty relevé: exit 1, loudly.

use Composer\Semver\Semver;

require_once __DIR__ . '/../../vendor/autoload.php';

const SEVERITY_RANK = ['critique' => 0, 'haute' => 1, 'inconnue' => 2, 'moyenne' => 3, 'basse' => 4];
const SEVERITY_LABEL = ['critical' => 'critique', 'high' => 'haute', 'medium' => 'moyenne', 'moderate' => 'moyenne', 'low' => 'basse'];
const GAP_RISK = ['patch' => 'faible', 'minor' => 'moyen', 'major' => 'élevé', 'inconnu' => 'moyen'];

/** @return array{0:int,1:int,2:int}|null */
function versionParts(string $version): ?array
{
    if (preg_match('/^v?(\d+)(?:\.(\d+))?(?:\.(\d+))?/', $version, $m) !== 1) {
        return null;
    }

    return [(int) $m[1], (int) ($m[2] ?? 0), (int) ($m[3] ?? 0)];
}

function gap(string $from, ?string $to): string
{
    $a = versionParts($from);
    $b = $to === null ? null : versionParts($to);
    if ($a === null || $b === null) {
        return 'inconnu';
    }
    if ($a[0] !== $b[0] || ($a[0] === 0 && $a[1] !== $b[1])) { // 0.x: a minor bump may break
        return 'major';
    }

    return $a[1] !== $b[1] ? 'minor' : 'patch';
}

function severity(mixed $raw): string
{
    return SEVERITY_LABEL[strtolower((string) $raw)] ?? 'inconnue';
}

/** @return list<array{id:string,titre:string,severite:string,lien:string}> */
function composerAdvisories(array $audit, string $package): array
{
    $list = [];
    foreach ((array) ($audit['advisories'][$package] ?? []) as $a) {
        $list[] = [
            'id' => (string) ($a['cve'] ?? $a['advisoryId'] ?? ''),
            'titre' => (string) ($a['title'] ?? ''),
            'severite' => severity($a['severity'] ?? null),
            'lien' => (string) ($a['link'] ?? ''),
        ];
    }

    return $list;
}

function importmapAdvisories(array $audit, string $package): array
{
    $list = [];
    foreach ((array) ($audit['packages'] ?? []) as $p) {
        foreach ((($p['package'] ?? null) === $package) ? (array) $p['vulnerabilities'] : [] as $v) {
            $list[] = [
                'id' => (string) ($v['cve_id'] ?? $v['ghsa_id'] ?? ''),
                'titre' => (string) ($v['summary'] ?? ''),
                'severite' => severity($v['severity'] ?? null),
                'lien' => (string) ($v['url'] ?? ''),
            ];
        }
    }

    return $list;
}

/** compatible | incompatible | inconnue, for the target PHP version. */
function phpCompatibility(array $requires, string $package, string $target): string
{
    if (!array_key_exists($package, $requires)) {
        return 'inconnue';
    }
    if ($requires[$package] === null) {
        return 'compatible';
    }
    try {
        return Semver::satisfies($target . '.0', (string) $requires[$package]) ? 'compatible' : 'incompatible';
    } catch (UnexpectedValueException) {
        return 'inconnue';
    }
}

function declaredConstraintBlocks(array $declared, string $package, ?string $latest): bool
{
    if ($latest === null || !isset($declared[$package])) {
        return false;
    }
    try {
        return !Semver::satisfies(ltrim($latest, 'v'), (string) $declared[$package]);
    } catch (UnexpectedValueException) {
        return false;
    }
}

/**
 * @param list<array{id:string,titre:string,severite:string,lien:string}> $advisories
 *
 * @return array<string,mixed>
 */
function buildItem(string $source, string $name, string $current, ?string $latest, array $advisories, string $compat, bool $constraintBlocks): array
{
    $gap = $latest === null ? 'aucun' : gap($current, $latest);
    $worst = $advisories === [] ? null : array_reduce($advisories, static fn(?string $c, array $a): string => $c === null || SEVERITY_RANK[$a['severite']] < SEVERITY_RANK[$c] ? $a['severite'] : $c);
    $immediate = $compat !== 'incompatible' && ($gap !== 'major' || $compat === 'compatible') && $latest !== null;
    $group = $advisories !== [] ? 'securite' : ($gap === 'major' ? 'majeures' : 'correctives');

    return [
        'source' => $source,
        'nom' => $name,
        'actuelle' => $current,
        'disponible' => $latest,
        'ecart' => $gap,
        'avis' => $advisories,
        'criticite' => $worst ?? ($gap === 'major' ? 'moyenne' : 'basse'),
        'compatibilite_php' => $compat,
        'rupture' => GAP_RISK[$gap] ?? 'faible',
        'contrainte_a_modifier' => $constraintBlocks,
        'mise_a_jour_immediate' => $immediate,
        'groupe' => $group,
    ];
}

/** @return list<array<string,mixed>> */
function composerItems(array $composer, string $target): array
{
    $outdated = $composer['outdated']['locked'] ?? $composer['outdated']['installed'] ?? [];
    $audit = (array) ($composer['audit'] ?? []);
    $items = [];
    $seen = [];
    foreach ((array) $outdated as $p) {
        $name = (string) $p['name'];
        $seen[$name] = true;
        $items[] = buildItem(
            'composer',
            $name,
            (string) $p['version'],
            (string) $p['latest'],
            composerAdvisories($audit, $name),
            phpCompatibility((array) ($composer['exigences_php'] ?? []), $name, $target),
            declaredConstraintBlocks((array) ($composer['declare'] ?? []), $name, (string) $p['latest']),
        );
    }
    // Vulnerable but already at the newest release (or transitive): still reported.
    foreach (array_keys((array) ($audit['advisories'] ?? [])) as $name) {
        if (!isset($seen[$name]) && composerAdvisories($audit, (string) $name) !== []) {
            $items[] = buildItem('composer', (string) $name, 'installée', null, composerAdvisories($audit, (string) $name), 'inconnue', false);
        }
    }

    return $items;
}

/** @return list<array<string,mixed>> */
function importmapItems(array $importmap): array
{
    $items = [];
    $seen = [];
    foreach ((array) ($importmap['outdated'] ?? []) as $p) {
        $name = (string) $p['name'];
        $seen[$name] = true;
        $items[] = buildItem('importmap', $name, (string) $p['current'], (string) $p['latest'], importmapAdvisories((array) ($importmap['audit'] ?? []), $name), 'sans objet', false);
    }
    foreach ((array) ($importmap['audit']['packages'] ?? []) as $p) {
        $advisories = importmapAdvisories((array) $importmap['audit'], (string) $p['package']);
        if (!isset($seen[$p['package']]) && $advisories !== []) {
            $items[] = buildItem('importmap', (string) $p['package'], (string) $p['version'], null, $advisories, 'sans objet', false);
        }
    }

    return $items;
}

/** @return array{0:string,1:string}|null [frankenphp version, php version] */
function imageVersions(string $tag): ?array
{
    return preg_match('/^(\d+\.\d+\.\d+)-php(\d+\.\d+\.\d+)-trixie$/', $tag, $m) === 1 ? [$m[1], $m[2]] : null;
}

/** @param array{0:string,1:string} $a @param array{0:string,1:string} $b */
function isNewer(array $a, array $b): bool
{
    $byFrankenphp = version_compare($a[0], $b[0]);

    return ($byFrankenphp !== 0 ? $byFrankenphp : version_compare($a[1], $b[1])) > 0;
}

/** @return array<string,mixed>|null */
function imageItem(array $image): ?array
{
    $current = isset($image['actuelle']) ? imageVersions((string) $image['actuelle']) : null;
    $newest = null;
    foreach ((array) ($image['publiees'] ?? []) as $tag) {
        $v = imageVersions((string) $tag);
        if ($v !== null && ($newest === null || isNewer($v, $newest))) {
            $newest = $v;
        }
    }
    if ($current === null || $newest === null || !isNewer($newest, $current)) {
        return null;
    }
    // A different PHP minor is not a routine bump: the project targets one PHP version.
    $phpMinor = static fn(string $v): string => implode('.', array_slice(explode('.', $v), 0, 2));
    $gap = $phpMinor($newest[1]) !== $phpMinor($current[1]) ? 'major' : gap($current[0], $newest[0]);
    $item = buildItem('image', (string) ($image['nom'] ?? 'image'), (string) $image['actuelle'], sprintf('%s-php%s-trixie', $newest[0], $newest[1]), [], 'sans objet', false);

    return ['ecart' => $gap, 'rupture' => GAP_RISK[$gap], 'groupe' => $gap === 'major' ? 'majeures' : 'correctives', 'criticite' => $gap === 'major' ? 'moyenne' : 'basse'] + $item;
}

/** Security first whatever the version gap, then by severity, then by name. */
function sortItems(array $items): array
{
    usort($items, static fn(array $a, array $b): int => [$a['avis'] === [] ? 1 : 0, SEVERITY_RANK[$a['criticite']], $a['nom']] <=> [$b['avis'] === [] ? 1 : 0, SEVERITY_RANK[$b['criticite']], $b['nom']]);

    return $items;
}

/** @return array{elements:list<array<string,mixed>>,avertissements:list<string>} */
function analyse(array $releve): array
{
    $warnings = array_map(static fn(mixed $e): string => 'Non vérifié : ' . $e, (array) ($releve['erreurs'] ?? []));
    $target = (string) ($releve['php_cible'] ?? '8.6');
    $items = [...composerItems((array) ($releve['composer'] ?? []), $target), ...importmapItems((array) ($releve['importmap'] ?? []))];
    $image = imageItem((array) ($releve['image'] ?? []));
    if ($image !== null) {
        $items[] = $image;
    }
    foreach ((array) ($releve['composer']['audit']['abandoned'] ?? []) as $name => $replacement) {
        $warnings[] = sprintf('Paquet abandonné : %s%s', $name, $replacement ? " (remplacé par $replacement)" : '');
    }

    return ['elements' => sortItems($items), 'avertissements' => $warnings];
}

function cell(string $text): string
{
    return str_replace(['|', "\n"], ['\\|', ' '], $text);
}

function actionOf(array $i): string
{
    return match (true) {
        $i['compatibilite_php'] === 'incompatible' => 'Incompatible avec PHP 8.6 : ne pas mettre à jour maintenant',
        !$i['mise_a_jour_immediate'] && $i['disponible'] === null => 'Aucune version corrigée connue : surveiller',
        !$i['mise_a_jour_immediate'] => 'Annonce de PHP 8.6 non confirmée : à vérifier avant de monter',
        $i['contrainte_a_modifier'] => 'Mise à jour possible après modification de la contrainte de `composer.json`',
        default => 'Mise à jour immédiate possible',
    };
}

function table(array $items): string
{
    $rows = ["| Dépendance | Actuelle | Disponible | PHP 8.6 | Criticité | Risque de rupture | Suite |", '| --- | --- | --- | --- | --- | --- | --- |'];
    foreach ($items as $i) {
        $rows[] = sprintf(
            '| `%s` (%s) | %s | %s | %s | **%s** | %s | %s |',
            cell($i['nom']),
            $i['source'],
            cell($i['actuelle']),
            cell((string) ($i['disponible'] ?? '—')),
            $i['compatibilite_php'],
            $i['criticite'],
            $i['rupture'],
            actionOf($i),
        );
    }
    foreach ($items as $i) {
        foreach ($i['avis'] as $a) {
            $rows[] = sprintf('- `%s` — %s (%s, %s) %s', $i['nom'], cell($a['titre']), $a['id'] ?: 'sans identifiant', $a['severite'], $a['lien']);
        }
    }

    return implode("\n", $rows);
}

function markdown(array $result, ?string $generatedAt): string
{
    $sections = ['securite' => 'Avis de sécurité', 'correctives' => 'Mises à jour correctives (à regrouper en une seule PR)', 'majeures' => 'Montées majeures (une PR chacune)'];
    $out = ['# Veille des versions' . ($generatedAt === null ? '' : " — relevé du $generatedAt"), '',
        'Issue tenue à jour par `.github/workflows/veille.yml`. Elle classe et explique ; la mise à jour reste une décision (voir « Mise à jour des dépendances » dans le README).', ''];
    foreach ($sections as $key => $title) {
        $items = array_values(array_filter($result['elements'], static fn(array $i): bool => $i['groupe'] === $key));
        if ($items !== []) {
            array_push($out, "## $title", '', table($items), '');
        }
    }
    if ($result['avertissements'] !== []) {
        array_push($out, '## Points non vérifiés ou à surveiller', '');
        array_push($out, ...array_map(static fn(string $w): string => "- $w", $result['avertissements']));
        $out[] = '';
    }

    return implode("\n", $out);
}

function main(array $argv): int
{
    $raw = stream_get_contents(STDIN);
    try {
        $releve = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        fwrite(STDERR, 'Relevé illisible (' . $e->getMessage() . ") : la collecte a échoué, rien n'est analysé.\n");

        return 1;
    }
    if (!is_array($releve)) {
        fwrite(STDERR, "Relevé invalide : un objet JSON est attendu.\n");

        return 1;
    }
    $result = analyse($releve);
    if (in_array('--format=json', $argv, true)) {
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";

        return 0;
    }
    if ($result['elements'] === [] && $result['avertissements'] === []) {
        fwrite(STDERR, "Rien à signaler : toutes les dépendances sont à jour et sans avis de sécurité.\n");

        return 0;
    }
    echo markdown($result, isset($releve['genere_le']) ? (string) $releve['genere_le'] : null);

    return 0;
}

exit(main($argv));
