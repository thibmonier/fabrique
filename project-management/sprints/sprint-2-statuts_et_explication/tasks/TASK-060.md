# TASK-060 — Exemples de requêtes et de réponses dans OpenAPI

| | |
| --- | --- |
| Type | `[DOC]` Documentation |
| User story | US-034 |
| Estimation | 3 h |
| Dépend de | TASK-056 |
| Créée le | 2026-12-25 |

## Description

Un contrat sans exemple se lit mal et s'implémente de travers. Les exemples viennent du jeu
fictif, jamais d'un export réel ni d'un nom de client (règle 1).

## Fichiers à créer ou modifier

- `src/**/ApiResource/`
- `var/openapi.yaml`

## Critères de validation

- [ ] Chaque opération porte un exemple de requête et de réponse
- [ ] Les exemples viennent du jeu fictif et sont cohérents avec lui
- [ ] Un exemple d'erreur accompagne chaque code d'erreur documenté
