# TASK-022 — Mesurer ADR-03 : calcul à la lecture, cible de 2 secondes

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-005 |
| Estimation | 4 h |
| Dépend de | TASK-021, TASK-012 |

## Description

**La mesure qui décide de la viabilité d'ADR-03** : 50 personnes, 100 projets, 5 ans. Si la cible n'est pas tenue, l'architecture se rouvre maintenant, pas après les dashboards.

## Fichiers à créer ou modifier

- `tests/Performance/`
- `docs/adr/ADR-03-calcul-a-la-lecture.md`

## Critères de validation

- [ ] La mesure est faite sur un jeu à l'échelle annoncée
- [ ] Le résultat est inscrit dans ADR-03
- [ ] Un dépassement déclenche la réouverture de l'ADR
