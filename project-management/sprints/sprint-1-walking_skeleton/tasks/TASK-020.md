# TASK-020 — « Non calculable » comme valeur de retour, pas comme erreur

| | |
| --- | --- |
| Type | `[CALC]` Calcul (PHP pur) |
| User story | US-005 |
| Estimation | 2 h |
| Dépend de | TASK-019 |

## Description

Un indicateur non calculable est un **état métier**, pas une exception technique : il se transporte jusqu'à l'écran et jusqu'à l'API.

## Fichiers à créer ou modifier

- `src/Steering/`

## Critères de validation

- [ ] Aucun cas « non calculable » ne lève d'exception
- [ ] L'état traverse l'API sans être transformé en erreur 500
