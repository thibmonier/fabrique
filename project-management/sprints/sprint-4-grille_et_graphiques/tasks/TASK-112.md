# TASK-112 — Tests du graphique de staffing, avant son code

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-036 |
| Estimation | 3 h |
| Dépend de | TASK-111 |
| Créée le | 2026-12-26 |

## Description

Trois séries — ferme, provisoire, besoin — sur huit semaines, et une légende qui les nomme.
Rouge constaté avant le code.

## Fichiers à créer ou modifier

- `tests/Web/StaffingChartTest.php`

## Critères de validation

- [ ] La phase rouge est constatée
- [ ] Les trois séries sont vérifiées par leurs valeurs
- [ ] La légende nomme les trois séries en toutes lettres
- [ ] Aucun motif d'absence n'apparaît (NFR-007)

## Scénarios d'acceptation couverts

Le staffing par semaine
