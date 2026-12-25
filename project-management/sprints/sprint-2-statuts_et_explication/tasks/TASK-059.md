# TASK-059 — Droits identiques pour l'écran, l'API et les exports

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-034 |
| Estimation | 3 h |
| Dépend de | TASK-055 |
| Créée le | 2026-12-25 |

## Description

La règle 5 du projet nomme trois canaux, pas deux : écran, API et exports. Les exports n'ont
jamais été comparés aux deux autres.

Preuve par mutation, comme pour le reste des droits.

## Fichiers à créer ou modifier

- `tests/Acces/ExportAccessTest.php`

## Critères de validation

- [ ] Un export rend exactement ce que l'acteur voit à l'écran
- [ ] Le masquage du coût journalier s'applique aussi aux exports
- [ ] Chaque porte retirée fait échouer un test
