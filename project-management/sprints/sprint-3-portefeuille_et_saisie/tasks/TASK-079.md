# TASK-079 — Tests de la saisie du reste à faire et de son effet

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-011 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

Avant le code. Une saisie de reste à faire n'est pas un formulaire : elle change
l'atterrissage, la marge à terminaison et le statut du projet. Ce sont trois règles de
calcul déjà livrées, et le test doit vérifier **l'effet sur elles**, pas seulement que la
ligne est écrite.

C'est exactement l'écart qu'a montré le sprint 2 : un critère vérifié à la surface laisse
passer ce qu'il prétend couvrir.

## Fichiers à créer ou modifier

- `tests/Integration/RemainingWorkTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Un test par scénario, les cinq nommés
- [ ] L'effet sur l'atterrissage, la marge à terminaison et le statut est vérifié
- [ ] Les tests échouent avant le code, et l'échec est constaté

## Scénarios d'acceptation couverts

Saisie sur un lot · Historique conservé · Ajustement par le directeur · Valeur négative · Saisie concurrente
