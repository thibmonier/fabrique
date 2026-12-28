# TASK-153 — Les deux règles contre data/résultats_attendus.json

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-152 |
| Créée le | 2026-12-27 |

## Description

La règle du projet est que les tests des règles de calcul s'ecrivent avant le code et se mesurent
contre `data/resultats_attendus.json`. Ces deux règles sont nées sans test et sans oracle : elles
les reçoivent maintenant.

Les cas limites comptent autant que le cas nominal : un projet sans jour vendu, une marge nulle,
une part facturée supérieure à cent pour cent.

## Fichiers à créer ou modifier

- `tests/Pilotage/MarginGapTest.php`
- `tests/Pilotage/BilledShareTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Chaque règle a son test unitaire, comparé à l'oracle
- [ ] Les cas limites sont couverts : zéro, absent, dépassement
- [ ] Les tests sont unitaires : ni base, ni client HTTP
- [ ] Ils citent la référence de l'exigence

## Scénarios d'acceptation couverts

Aucun : tâche de processus
- Marges du projet P001
