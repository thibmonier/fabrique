# TASK-025 — Authentification et session

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-008 |
| Estimation | 4 h |
| Dépend de | TASK-024 |

## Description

Connexion, déconnexion, session expirée après 15 à 30 minutes d'inactivité, protection contre la force brute.

## Fichiers à créer ou modifier

- `config/packages/security.yaml`
- `src/Access/Security/`

## Critères de validation

- [ ] La session expire
- [ ] La déconnexion invalide la session
- [ ] Les tentatives sont limitées
