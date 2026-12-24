# TASK-024 — Matrice de droits, écrite avant le code

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-008 |
| Estimation | 5 h |
| Dépend de | TASK-023 |

## Description

Chaque opération × deux rôles × projet possédé ou non × non authentifié, **à l'écran et par l'API**. C'est l'exigence que le projet déclare non négociable.

## Fichiers à créer ou modifier

- `tests/Access/PermissionMatrixTest.php`

## Critères de validation

- [ ] La matrice couvre les deux accès
- [ ] Un projet non possédé répond 404 et non 403
- [ ] Un refus à l'écran est un refus par l'API
