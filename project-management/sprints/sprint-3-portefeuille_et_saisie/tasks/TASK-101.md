# TASK-101 — Régénérer le contrat OpenAPI et le commiter

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | aucune (tâche transverse) |
| Estimation | 1 h |
| Dépend de | TASK-074, TASK-089, TASK-096 |
| Créée le | 2026-12-26 |

## Description

Quatre ressources d'API sont ajoutées ce sprint. Le garde-fou de CI posé par
`TASK-071` fera échouer la branche tant que `docs/openapi.yaml` n'aura pas été régénéré
depuis le code.

C'est volontairement la dernière tâche du sprint : régénérer avant la fin produirait un
contrat déjà périmé.

    docker compose exec app php bin/console api:openapi:export --yaml --output=docs/openapi.yaml

## Fichiers à créer ou modifier

- `docs/openapi.yaml`

## Critères de validation

- [ ] Le script `scripts/ci/check-openapi-contract.sh` sort en 0
- [ ] Les quatre nouvelles ressources figurent au contrat
- [ ] Aucune modification de `src/` dans cette tâche

## Scénarios d'acceptation couverts

—
