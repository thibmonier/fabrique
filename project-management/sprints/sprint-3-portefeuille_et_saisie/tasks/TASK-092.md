# TASK-092 — Tests du staffing sur huit semaines

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-013 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

Avant le code. Huit semaines à partir du 18 janvier 2027 — la date de référence du jeu
fictif, qui vient de `REFERENCE_DATE` et non de l'horloge : un test qui dépend de la date
du jour est instable, ce que la règle 07 interdit.

Le ferme et le provisoire distingués, le besoin non couvert visible, la semaine couverte
qui ne signale rien, et le projet sans aucune affectation.

## Fichiers à créer ou modifier

- `tests/Web/StaffingTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Un test par scénario, les cinq nommés
- [ ] Le temps est injecté, jamais lu à l'horloge
- [ ] Les tests échouent avant le code, et l'échec est constaté

## Scénarios d'acceptation couverts

Huit semaines de staffing · Besoin entièrement couvert · Chef de projet limité à ses équipes · Aucun motif d'absence · Aucune affectation
