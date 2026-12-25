# TASK-043 — Le statut agrège les six critères et porte ses motifs

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 3 h |
| Dépend de | TASK-040, TASK-041, TASK-042 |
| Créée le | 2026-12-25 |

## Description

Le statut d'un projet est le plus sévère de ses six critères, et il rend la liste des motifs
qui l'expliquent. Un statut sans motif n'apprend rien au chef de projet, et c'est l'objectif
du sprint : « comprend d'où vient chaque chiffre ».

L'agrégation réutilise `minimumStatus()` et l'énumération `Reason` de `src/Pilotage`
plutôt que d'ouvrir un deuxième mécanisme (règle DRY).

## Fichiers à créer ou modifier

- `src/Pilotage/ProjectStatus.php`
- `src/Pilotage/Reason.php`
- `src/Pilotage/ProjectIndicators.php`

## Critères de validation

- [ ] Le statut rendu est le plus sévère des six critères
- [ ] Chaque critère déclenché apparaît dans les motifs, avec son libellé en français
- [ ] Un critère non évaluable est signalé comme tel, il ne compte pas pour vert
