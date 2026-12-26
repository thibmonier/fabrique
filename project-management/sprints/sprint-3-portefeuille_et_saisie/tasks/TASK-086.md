# TASK-086 — Tests de l'échéancier et du critère d'échéance

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-012 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

Avant le code. Le critère « échéance non facturée » existe depuis `US-007` avec ses
seuils de 5 et 15 jours, mais aucune donnée d'échéance n'entre aujourd'hui par
l'application : il n'est éprouvé que par les fixtures.

Les deux bornes, 7 jours pour l'orange et 20 pour le rouge, plus le facturé d'avance et
l'absence d'échéance. Les attendus viennent de `data/resultats_attendus.json`.

## Fichiers à créer ou modifier

- `tests/Web/BillingScheduleTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Un test par scénario, les cinq nommés
- [ ] Les deux bornes du critère sont testées, orange et rouge
- [ ] Les tests échouent avant le code, et l'échec est constaté

## Scénarios d'acceptation couverts

États de l'échéancier · Facturé d'avance · Retard modéré · Retard critique · Aucune échéance
