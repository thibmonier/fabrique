# TASK-096 — Ressource API du staffing, et son contrat

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-013 |
| Estimation | 2 h |
| Dépend de | TASK-093 |
| Créée le | 2026-12-26 |

## Description

`GET /api/projets/{id}/staffing`, mêmes chiffres, mêmes droits, même absence de motif
d'absence que l'écran. Étendu à `ChannelParityTest` et décrit dans le contrat OpenAPI.

## Fichiers à créer ou modifier

- `src/Web/Api/StaffingResource.php`
- `tests/Web/ChannelParityTest.php`

## Critères de validation

- [ ] Les chiffres de l'API et de l'écran coïncident
- [ ] Aucun motif d'absence n'est exposé par l'API
- [ ] `ChannelParityTest` couvre le staffing

## Scénarios d'acceptation couverts

Huit semaines de staffing · Chef de projet limité à ses équipes · Aucun motif d'absence
