# TASK-002 — Compose : application et PostgreSQL, démarrage en une commande

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 3 h |
| Dépend de | TASK-001 |

## Description

Service applicatif et PostgreSQL, volumes, variables d'environnement. Aucun secret dans le dépôt.

## Fichiers à créer ou modifier

- `compose.yaml`
- `.env.example`

## Critères de validation

- [ ] Une seule commande démarre l'ensemble
- [ ] L'application répond sur son port local
- [ ] Aucun secret versionné
