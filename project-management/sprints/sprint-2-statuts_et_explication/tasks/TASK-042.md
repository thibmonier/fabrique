# TASK-042 — Critères de consommé supérieur au vendu et de point hebdomadaire manquant

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 4 h |
| Dépend de | TASK-039 |
| Créée le | 2026-12-25 |

## Description

Le critère immédiat — consommé au-delà des jours vendus passe le projet au rouge sans
gradation — et le critère du point hebdomadaire absent (orange 1 semaine, rouge 2).

Le premier n'a pas de seuil orange : c'est voulu dans `docs/02`, et le code ne doit pas en
inventer un pour uniformiser avec les autres.

## Fichiers à créer ou modifier

- `src/Pilotage/Criterion/OverConsumptionCriterion.php`
- `src/Pilotage/Criterion/MissingWeeklyReportCriterion.php`

## Critères de validation

- [ ] Les tests de TASK-038 passent pour ces deux critères
- [ ] Le dépassement de consommation donne rouge directement, sans palier orange
- [ ] Un projet qui n'attend pas encore son premier point n'est pas pénalisé
