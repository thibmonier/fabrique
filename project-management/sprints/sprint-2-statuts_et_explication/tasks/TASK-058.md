# TASK-058 — Filtres et tri de l'API alignés sur l'écran

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-034 |
| Estimation | 3 h |
| Dépend de | TASK-055 |
| Créée le | 2026-12-25 |

## Description

Si l'écran trie les projets par statut et que l'API ne le peut pas, les deux canaux ne
répondent pas à la même question. La parité ne porte pas que sur les droits.

Aucun filtre inventé pour l'occasion : seulement ceux que l'écran utilise déjà (règle YAGNI).

## Fichiers à créer ou modifier

- `src/**/ApiResource/`
- `src/Web/`

## Critères de validation

- [ ] Tout tri ou filtre offert par un écran est offert par l'API
- [ ] Aucun filtre exposé sans usage côté écran
- [ ] Un filtre ne contourne jamais les droits : un projet masqué reste masqué
