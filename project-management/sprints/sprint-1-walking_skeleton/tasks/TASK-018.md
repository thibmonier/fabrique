# TASK-018 — Tests des cas « non calculable »

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-005 |
| Estimation | 3 h |
| Dépend de | TASK-017 |

## Description

Jours vendus nuls, aucun reste à faire saisi, consommé et reste à faire nuls. Chacun produit « non calculable » et un projet orange, jamais une division par zéro.

## Fichiers à créer ou modifier

- `tests/Steering/EdgeCaseTest.php`

## Critères de validation

- [ ] Les trois cas de docs/02 sont couverts
- [ ] Aucune division par zéro
