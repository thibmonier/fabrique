# TASK-040 — Critères de dérive et d'écart de marge

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 4 h |
| Dépend de | TASK-039 |
| Créée le | 2026-12-25 |

## Description

Les deux critères qui comparent un chiffre calculé à sa promesse : dérive de l'atterrissage
contre les jours vendus (orange 5 %, rouge 10 %) et écart entre marge vendue et marge à
terminaison (orange 3 points, rouge 8 points).

Les deux doivent rendre « non évaluable » quand leur diviseur manque, sans inventer de zéro :
c'est la règle écrite dans `docs/02`, section « Valeurs non calculables ».

## Fichiers à créer ou modifier

- `src/Pilotage/Criterion/DriftCriterion.php`
- `src/Pilotage/Criterion/MarginGapCriterion.php`

## Critères de validation

- [ ] Les tests de TASK-038 passent pour ces deux critères
- [ ] Un diviseur absent donne « non évaluable », jamais zéro ni une exception
- [ ] Méthodes sous 20 lignes, aucun `if` imbriqué au-delà de trois niveaux
