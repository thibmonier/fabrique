# TASK-116 — Panther : les deux graphiques dans les deux thèmes

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-036 |
| Estimation | 4 h |
| Dépend de | TASK-115 |
| Créée le | 2026-12-26 |

## Description

Les graphiques rendus par un vrai navigateur, en clair et en sombre, contrastes mesurés par
`getComputedStyle`. Le test échoue si une série descend sous 3:1 ou si la hiérarchie
s'inverse entre les thèmes.

## Fichiers à créer ou modifier

- `tests/Panther/ChartScreenTest.php`

## Critères de validation

- [ ] Les deux graphiques présents dans les deux thèmes
- [ ] Chaque série mesurée, pas supposée
- [ ] Une mutation de couleur fait échouer le test, vérifié

## Scénarios d'acceptation couverts

Lisible en thème sombre · La consommation cumulée face au vendu · Le staffing par semaine
