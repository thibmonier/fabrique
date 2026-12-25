# TASK-044 — Table d'historique des statuts et sa migration

| | |
| --- | --- |
| Type | `[DB]` Base de données |
| User story | US-007 |
| Estimation | 3 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

L'historique permet de voir qu'un projet s'est dégradé, pas seulement qu'il est rouge
aujourd'hui. `docs/03` doit d'abord décrire la table et son index (règle 3 : la
spécification avant le code).

La table appartient au module Suivi, qui n'écrit dans aucune table d'un autre module.

## Fichiers à créer ou modifier

- `docs/03-donnees.md`
- `src/Migrations/`
- `src/Suivi/`

## Critères de validation

- [ ] `docs/03` décrit la table, ses colonnes et son index avant la migration
- [ ] La migration est réversible, `down()` testé
- [ ] Un index sert la lecture réelle : l'historique d'un projet dans l'ordre des dates
