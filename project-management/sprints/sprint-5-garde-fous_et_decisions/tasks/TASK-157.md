# TASK-157 — Recete refusé, et la dérive ne bouge plus

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-156 |
| Créée le | 2026-12-27 |

## Description

Le critère mesurable de U-01, et le cinquième des cinq bloquants à devenir rouge. Le test rejoue
exactement le scénario de l'audit : saisir « Recete », constater le refus, puis vérifier que la
dérive du projet reste à +12,3 % au lieu de passer à +15,5 %. L'assertion porte sur la
dérive, telle que `audit-ux.md` du sprint 4 la mesure, et non sur la marge.

C'est la forme qui a tenu au sprint 4 : reproduire le défaut lui-même, pas une approximation.

## Fichiers à créer ou modifier

- `tests/Integration/LotValidationTest.php`
- `tests/Pilotage/MarginNonRegressionTest.php`

## Critères de validation

- [ ] « Recete » est refuse aux trois entrées
- [ ] La dérive du projet témoin reste à sa valeur attendue
- [ ] Retirer la validation rend les deux tests rouges
- [ ] Les tests citent U-01 et la référence de l'exigence

## Scénarios d'acceptation couverts

Aucun : tâche de processus
