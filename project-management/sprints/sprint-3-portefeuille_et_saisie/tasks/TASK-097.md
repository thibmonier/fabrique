# TASK-097 — Droits du staffing, prouvés par mutation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-013 |
| Estimation | 2 h |
| Dépend de | TASK-096 |
| Créée le | 2026-12-26 |

## Description

Le staffing nomme des personnes et leurs absences : le périmètre y est plus sensible
qu'ailleurs. Un chef de projet qui verrait les équipes d'un autre projet lirait qui est
absent, et quand.

## Fichiers à créer ou modifier

- `tests/Acces/StaffingAccessTest.php`

## Critères de validation

- [ ] Un test par profil, écran et API
- [ ] Mutation : dégrader la porte fait échouer au moins un test, et c'est constaté
- [ ] Aucun collaborateur hors périmètre n'apparaît, même par un total

## Scénarios d'acceptation couverts

Chef de projet limité à ses équipes
