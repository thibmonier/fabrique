# TASK-013 — Opérations d'API d'import et erreurs RFC 9457

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-003 |
| Estimation | 4 h |
| Dépend de | TASK-012 |

## Description

`POST /api/imports` et `GET /api/imports/{id}`, conformes aux schémas de `architecture/api.md`.

## Fichiers à créer ou modifier

- `src/Integration/ApiResource/`

## Critères de validation

- [ ] Les réponses suivent le schéma
- [ ] Les erreurs sont au format RFC 9457
- [ ] L'opération figure dans OpenAPI
