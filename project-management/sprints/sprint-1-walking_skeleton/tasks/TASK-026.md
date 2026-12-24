# TASK-026 — Filtrage des listes et des agrégats, refus par défaut

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-008 |
| Estimation | 5 h |
| Dépend de | TASK-025 |

## Description

Tout ce qui n'est pas explicitement autorisé est refusé. **Le filtrage s'applique aussi aux totaux**, pas seulement aux listes.

## Fichiers à créer ou modifier

- `src/Access/Voter/`
- `src/Project/Repository/`

## Critères de validation

- [ ] Un chef de projet ne voit que ses projets, listes et totaux compris
- [ ] 404 sur un projet non possédé
