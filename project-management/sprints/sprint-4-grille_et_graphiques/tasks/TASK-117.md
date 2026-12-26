# TASK-117 — Tests de l'accueil : alertes classées, règle, seuil, lien

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-023 |
| Estimation | 4 h |
| Dépend de | TASK-104 |
| Créée le | 2026-12-26 |

## Description

Classement par gravité puis par ancienneté, chaque alerte portant sa règle, sa valeur, son
seuil et son lien d'action. Et le cas d'une alerte dont la règle n'est pas lisible. Rouge
constaté avant le code.

## Fichiers à créer ou modifier

- `tests/Web/HomeAlertsTest.php`

## Critères de validation

- [ ] La phase rouge est constatée
- [ ] L'ordre est vérifié sur un jeu où gravité et ancienneté se contredisent
- [ ] Chaque alerte porte règle, valeur, seuil et lien
- [ ] Une alerte sans règle lisible le dit, et ne disparaît pas

## Scénarios d'acceptation couverts

Classement par gravité · Alerte sans règle lisible · Accès direct à l'action
