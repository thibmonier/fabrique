# TASK-068 — Détail du calcul ouvert depuis le chiffre

| | |
| --- | --- |
| Type | `[FE-WEB]` Frontend Web |
| User story | US-006 |
| Estimation | 4 h |
| Dépend de | TASK-067 |
| Créée le | 2026-12-25 |

## Description

L'objectif du sprint : « comprend d'où vient chaque chiffre ». Le détail montre les termes du
calcul — jours, coûts, chiffre d'affaires — et la formule appliquée, telle que `docs/02` la
décrit.

Il s'ouvre depuis le chiffre lui-même, au clavier comme à la souris.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`
- `assets/controllers/`

## Critères de validation

- [ ] Le détail nomme chaque terme et la formule, en français
- [ ] Il s'ouvre et se ferme au clavier, vérifié par un test Panther
- [ ] Les chiffres du détail sont ceux du service, aucun recalculé côté écran
