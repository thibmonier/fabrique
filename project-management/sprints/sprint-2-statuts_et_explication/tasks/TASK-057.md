# TASK-057 — Conformité des erreurs à la RFC 9457 sur toutes les ressources

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-034 |
| Estimation | 3 h |
| Dépend de | TASK-056 |
| Créée le | 2026-12-25 |

## Description

Une erreur d'API doit être exploitable par un client : type, titre, statut, détail. Le format
a déjà été source d'une contradiction au sprint 1 — `api.md` citait la RFC 7807, les tâches
la 9457 — et un test vaut mieux qu'un accord verbal.

## Fichiers à créer ou modifier

- `tests/Api/ProblemDetailsTest.php`

## Critères de validation

- [ ] Chaque code d'erreur rendu par l'API est vérifié sur sa forme
- [ ] Le type d'erreur est une URI stable, pas un libellé variable
- [ ] Aucune trace d'exécution n'apparaît dans une réponse d'erreur
