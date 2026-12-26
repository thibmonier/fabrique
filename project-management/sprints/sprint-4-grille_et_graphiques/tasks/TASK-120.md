# TASK-120 — « À faire cette semaine » : la liste d'actions

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-023 |
| Estimation | 4 h |
| Dépend de | TASK-118 |
| Créée le | 2026-12-26 |

## Description

Les points hebdomadaires à remplir, les temps manquants et les actions échues, restreints au
périmètre de la personne. Chaque élément porte son projet et son échéance.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/WeeklyTodoService.php`

## Critères de validation

- [ ] Les trois genres d'action sont couverts
- [ ] Le périmètre de droits est appliqué côté serveur
- [ ] Un élément sans échéance ne fabrique pas de fausse urgence
- [ ] L'état sans aucune action est traité

## Scénarios d'acceptation couverts

Lecture en moins de deux minutes · Projets d'autres chefs de projet
