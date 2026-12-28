# TASK-149 — ADR-06 remplacé par le SVG serveur, et docs/05 mis en accord

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 10 de la rétrospective, arbitrée par le Product Owner le 27/12/2026 : amender `ADR-06` vers
le SVG serveur, l'option la moins chère et déjà livrée. L'ADR reçoit un statut « remplacé par »,
date, et dit ce que la décision coûte : pas d'infobulle au survol sans JavaScript.

`docs/05` nomme encore Chart.js à la ligne 155 : il est mis en accord dans le même changement,
sinon la contradiction se déplace au lieu de disparaître.

## Fichiers à créer ou modifier

- `docs/adr/ADR-06-bibliotheque-de-graphiques.md`
- `docs/05-architecture.md`

## Critères de validation

- [ ] `ADR-06` porte un statut « remplacé par », date du 27/12/2026
- [ ] Le coût de la décision est écrit : pas de survol sans JavaScript
- [ ] `docs/05` ne nomme plus Chart.js comme la bibliothèque retenue
- [ ] `grep -rn 'Chart.js' docs/` ne laisse que des mentions historiques

## Scénarios d'acceptation couverts

Aucun : tâche de processus
