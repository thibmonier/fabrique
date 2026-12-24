# TASK-035 — Test de cohérence entre l'écran et l'API

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-010 |
| Estimation | 3 h |
| Dépend de | TASK-032 |

## Description

Les quatre chiffres de P001 sont identiques à l'écran et par l'API. **Premier jalon de FR-014**, la promesse centrale du produit.

## Fichiers à créer ou modifier

- `tests/Consistency/ProjectSheetTest.php`

## Critères de validation

- [ ] Le test échoue si une valeur diverge
- [ ] Les valeurs attendues viennent de data/resultats_attendus.json
