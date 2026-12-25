# TASK-056 — Décrire dans OpenAPI les ressources non documentées

| | |
| --- | --- |
| Type | `[DOC]` Documentation |
| User story | US-034 |
| Estimation | 3 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

La définition de terminé exige que chaque fonction soit « décrite dans OpenAPI ». Rien ne
vérifie aujourd'hui que ce soit le cas : `var/openapi.yaml` est généré en CI puis ignoré.

Cette tâche comble la description ; la vérification est la tâche transverse TASK-071.

## Fichiers à créer ou modifier

- `src/**/ApiResource/`
- `var/openapi.yaml`

## Critères de validation

- [ ] Chaque ressource exposée a sa description, ses paramètres et ses codes de retour
- [ ] Les schémas d'erreur suivent la RFC 9457
- [ ] L'authentification requise est décrite pour chaque opération
