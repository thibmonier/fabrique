# TASK-017 — Tests des règles de calcul, écrits avant le code

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-005 |
| Estimation | 4 h |
| Dépend de | TASK-003 |

## Description

**Obligation du projet : les tests des règles de calcul précèdent le code.** Comparaison directe à `data/resultats_attendus.json` : atterrissage 360 j et dérive +12,5 % pour P001.

## Fichiers à créer ou modifier

- `tests/Steering/CalculationTest.php`

## Critères de validation

- [ ] Les tests échouent avant l'implémentation
- [ ] Chaque valeur attendue vient de data/resultats_attendus.json, aucune n'est recopiée à la main
