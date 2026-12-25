# TASK-062 — Analyse de compatibilité et de criticité

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-002 |
| Estimation | 4 h |
| Dépend de | TASK-061 |
| Créée le | 2026-12-25 |

## Description

Une liste de versions en retard n'aide personne : il faut savoir ce qui est urgent et ce qui
casse. La criticité vient des avis de sécurité, la compatibilité de l'écart de version
majeure et des contraintes déclarées dans `composer.json`.

L'analyse ne décide pas à la place de l'humain : elle classe et explique, la mise à jour
reste une décision.

## Fichiers à créer ou modifier

- `Tools/veille/analyse.php`

## Critères de validation

- [ ] Chaque mise à jour en retard porte sa criticité et son risque de rupture
- [ ] Un avis de sécurité remonte en tête, quel que soit l'écart de version
- [ ] L'analyse ne lance aucune mise à jour
