# TASK-110 — Série de consommation cumulée, en PHP pur

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-036 |
| Estimation | 4 h |
| Dépend de | TASK-109 |
| Créée le | 2026-12-26 |

## Description

Le cumul hebdomadaire du consommé, le vendu et l'atterrissage, calculés dans `src/Pilotage`
sans base ni framework, comme l'impose `docs/05`. La lecture des semaines vient de `temps`,
déjà indexée par `(projet_id, semaine_du)` depuis l'ADR-03.

Aucune règle de calcul nouvelle : l'atterrissage et le vendu existent déjà et sont appelés,
jamais recopiés (NFR-010).

## Fichiers à créer ou modifier

- `src/Pilotage/ConsumptionSeries.php`
- `src/Web/Portfolio/ConsumptionSeriesRepository.php`
- `tests/Pilotage/ConsumptionSeriesTest.php`

## Critères de validation

- [ ] Le cumul est exact sur `data/resultats_attendus.json`
- [ ] Aucune règle de calcul n'est dupliquée
- [ ] Le code de calcul ne touche ni la base ni le framework
- [ ] Couverture de branches ≥ 90 % sur le nouveau code de `src/Pilotage`

## Scénarios d'acceptation couverts

La consommation cumulée face au vendu
