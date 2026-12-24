# TASK-009 — Entités et migration de l'import, avec les clés d'unicité de docs/03

| | |
| --- | --- |
| Type | `[DB]` Base de données |
| User story | US-003 |
| Estimation | 5 h |
| Dépend de | TASK-003 |

## Description

Entités import, projet, lot, collaborateur, temps. **Les clés d'unicité de `docs/03-donnees.md` sont posées comme contraintes de base**, pas seulement dans le code : c'est ce qui rend l'import rejouable.

## Fichiers à créer ou modifier

- `src/Integration/Entity/`
- `migrations/`

## Critères de validation

- [ ] La migration s'applique et se renverse
- [ ] Un doublon sur une clé d'unicité est refusé par la base
