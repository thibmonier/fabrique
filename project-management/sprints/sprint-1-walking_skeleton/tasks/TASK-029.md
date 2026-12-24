# TASK-029 — En-têtes de sécurité

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-008 |
| Estimation | 2 h |
| Dépend de | TASK-003 |

## Description

CSP, X-Content-Type-Options nosniff, X-Frame-Options DENY, HSTS, Referrer-Policy stricte, Permissions-Policy.

## Fichiers à créer ou modifier

- `config/packages/`
- `Caddyfile`

## Critères de validation

- [ ] Les en-têtes obligatoires de la règle 11 sont présents
