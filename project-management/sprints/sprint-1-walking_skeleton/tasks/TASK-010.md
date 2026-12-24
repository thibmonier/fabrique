# TASK-010 — Tests d'import écrits avant le code

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-003 |
| Estimation | 4 h |
| Dépend de | TASK-009 |

## Description

Rejeu à l'identique, ligne en erreur avec son numéro et son motif, doublon exact ignoré, ligne disparue signalée sans suppression. Jeux : `data/cas-limites/temps.csv`.

## Fichiers à créer ou modifier

- `tests/Integration/ImportTest.php`

## Critères de validation

- [ ] Les tests échouent avant l'implémentation (phase rouge)
- [ ] Les cas limites de data/cas-limites sont couverts
