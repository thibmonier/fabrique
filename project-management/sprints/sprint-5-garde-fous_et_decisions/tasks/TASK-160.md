# TASK-160 — Paralléliser style, PHPStan, Deptrac et le contrat OpenAPI

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | US-038 |
| Estimation | 3 h |
| Dépend de | TASK-158 |
| Créée le | 2026-12-27 |

## Description

Les contrôles qui ne dépendent pas de la base ni du navigateur n'ont aucune raison de s'attendre
les uns les autres. Ils deviennent des emplois parallèles, partageant l'image construite une fois.

La mesure du 27/12/2026 donne 3 min 58 s pour l'emploi `quality` : l'essentiel est la construction
de l'image et `composer install`, donc le gain tient à ne pas les refaire plutot qu'a lancer plus
de machines.

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Les contrôles indépendants tournent en parallèle
- [ ] L'image n'est construite qu'une fois et partagée
- [ ] La durée totale sur une pull request diminue, mesure à l'appui
- [ ] Aucun contrôle ne disparaît au passage
- [ ] L'échec d'un emploi parallèle rend la pull request rouge, sans masquer les autres résultats

## Scénarios d'acceptation couverts

Un changement de code est vérifié en parallèle ; Un emploi parallèle échoue
