# TASK-141 — check-screen-composition.php : chaque écran porte les régions que docs/04 lui attribue

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 3 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

C'est `TASK-129`, la tâche non faite du sprint 4, reprise ici. Le contrôle vérifie que chaque écran
porte les régions que `docs/04` lui attribue : quatre cartes d'indicateur sur la fiche, une région
d'alertes et une région d'actions sur l'accueil, au moins un graphique sur la fiche. Il échoue en
nommant l'écran et la région absente.

Sans lui, la dérive reprend au sprint suivant : rien aujourd'hui ne vérifie une structure, et c'est
ce qui a laissé l'application s'eloigner de ses maquettes pendant trois sprints.

## Fichiers à créer ou modifier

- `scripts/ci/check-screen-composition.php`
- `.github/workflows/ci.yml`
- `docs/04-design-system.md`

## Critères de validation

- [ ] Le contrôle lit le tableau des écrans de `docs/04`
- [ ] Il échoue en nommant l'écran et la région absente
- [ ] Il tourne dans l'emploi `quality`
- [ ] Il est vert sur l'état actuel des six écrans

## Scénarios d'acceptation couverts

Aucun : tâche de processus
