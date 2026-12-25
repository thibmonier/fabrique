# TASK-052 — Écran du rapport d'anomalies

| | |
| --- | --- |
| Type | `[FE-WEB]` Frontend Web |
| User story | US-004 |
| Estimation | 4 h |
| Dépend de | TASK-051 |
| Créée le | 2026-12-25 |

## Description

L'écran lit le même service que l'API : une règle vit à un seul endroit, et un rapport qui
diverge selon le canal fait perdre la confiance dans les deux.

Il s'inscrit dans le cadre commun posé en fin de sprint 1 — menu à icônes, bandeau, titre de
page — plutôt que d'ouvrir une mise en page de plus.

## Fichiers à créer ou modifier

- `templates/integration/`
- `src/Web/`

## Critères de validation

- [ ] L'écran hérite de la coquille commune, sans mise en page propre
- [ ] Les anomalies sont groupées par type et leur nombre est visible
- [ ] Le cas d'un import sans anomalie est traité, avec un message explicite
- [ ] Écran utilisable au clavier
