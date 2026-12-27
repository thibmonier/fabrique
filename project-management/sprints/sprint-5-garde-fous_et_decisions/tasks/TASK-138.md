# TASK-138 — check-decision-coherence.php : un paquet non nommé dans docs/05 ou un ADR

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-137 |
| Créée le | 2026-12-27 |

## Description

Le contrôle lit `composer.json`, en retire les paquets de la plateforme, et échoue en nommant tout
paquet dont le nom n'apparaît ni dans `docs/05` ni dans un fichier de `docs/adr/`. Il ne juge pas
la pertinence de la décision : il vérifie qu'une décision existe.

Même forme que `check-openapi-contract.sh` et `check-task-coverage.php` : un script, un message qui
nomme ce qui manque, un code de sortie.

## Fichiers à créer ou modifier

- `scripts/ci/check-decision-coherence.php`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Le contrôle nomme chaque paquet non déclaré
- [ ] Les paquets de la plateforme (`ext-*`, `php`) sont hors périmètre
- [ ] Il tourne dans l'emploi `quality`
- [ ] Il est vert sur l'état actuel du dépôt, ou les manques sont comblés

## Scénarios d'acceptation couverts

Aucun : tâche de processus
