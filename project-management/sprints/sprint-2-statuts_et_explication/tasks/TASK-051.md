# TASK-051 — Rapport d'anomalies d'un import exposé par l'API

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-004 |
| Estimation | 3 h |
| Dépend de | TASK-050 |
| Créée le | 2026-12-25 |

## Description

Le rapport d'un import, lisible par l'API avant de l'être par l'écran, pour que la définition
de terminé — « fonction disponible par l'API et décrite dans OpenAPI » — soit tenue dès
l'origine et non ajoutée après coup.

Les erreurs suivent la RFC 9457, comme le reste de l'API.

## Fichiers à créer ou modifier

- `src/Integration/ApiResource/`
- `var/openapi.yaml`

## Critères de validation

- [ ] Le rapport est accessible par l'API et décrit dans OpenAPI
- [ ] Les erreurs sont en `application/problem+json`
- [ ] Un import inexistant renvoie 404, pas une liste vide
