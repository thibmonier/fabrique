# TASK-089 — Ressource API de l'échéancier, et son contrat

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-012 |
| Estimation | 2 h |
| Dépend de | TASK-087 |
| Créée le | 2026-12-26 |

## Description

`GET /api/projets/{id}/echeancier`, mêmes chiffres et mêmes droits que l'écran, étendu
à `ChannelParityTest`. Décrit dans le contrat OpenAPI, régénéré par `TASK-101`.

## Fichiers à créer ou modifier

- `src/Web/Api/BillingScheduleResource.php`
- `tests/Web/ChannelParityTest.php`

## Critères de validation

- [ ] Les chiffres de l'API et de l'écran coïncident
- [ ] `ChannelParityTest` couvre l'échéancier
- [ ] Erreurs RFC 9457

## Scénarios d'acceptation couverts

États de l'échéancier · Facturé d'avance · Aucune échéance
