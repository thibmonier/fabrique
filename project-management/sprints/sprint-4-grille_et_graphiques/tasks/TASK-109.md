# TASK-109 — Tests du graphique de consommation, avant son code

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-036 |
| Estimation | 4 h |
| Dépend de | TASK-104 |
| Créée le | 2026-12-26 |

## Description

Trois séries attendues — consommé cumulé, vendu en ligne de référence, atterrissage —, un
`role="img"` dont l'`aria-label` énonce le constat, et l'état sans aucune semaine
consommée. Rouge constaté avant le code.

## Fichiers à créer ou modifier

- `tests/Web/ConsumptionChartTest.php`

## Critères de validation

- [ ] La phase rouge est constatée et sa valeur reportée
- [ ] Les trois séries sont vérifiées par leurs valeurs, pas par la présence d'un SVG
- [ ] L'absence de semaine consommée ne produit aucun graphique, mais une phrase
- [ ] Les mêmes chiffres restent lisibles hors du graphique

## Scénarios d'acceptation couverts

La consommation cumulée face au vendu · Aucune semaine consommée · Jamais une image seule
