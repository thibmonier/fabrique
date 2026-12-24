# TASK-023 — Entités utilisateur, rôle et journal

| | |
| --- | --- |
| Type | `[DB]` Base de données |
| User story | US-008 |
| Estimation | 3 h |
| Dépend de | TASK-003 |

## Description

Mot de passe haché en Argon2id (128 MiB, t ≥ 3, p = 1). Le journal consigne les événements d'accès sans donnée personnelle complète.

## Fichiers à créer ou modifier

- `src/Access/Entity/`
- `migrations/`

## Critères de validation

- [ ] Aucun mot de passe en clair
- [ ] Le journal ne contient ni mot de passe ni jeton
