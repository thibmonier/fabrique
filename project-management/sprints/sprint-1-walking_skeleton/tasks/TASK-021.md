# TASK-021 — Service d'indicateurs appelé par l'écran et par l'API

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-005 |
| Estimation | 3 h |
| Dépend de | TASK-020 |

## Description

Le point d'appel unique des règles, pour que l'écran et l'API ne puissent pas diverger.

## Fichiers à créer ou modifier

- `src/Steering/Service/`

## Critères de validation

- [ ] Écran et API passent par le même service
- [ ] Aucun calcul dans un contrôleur ni dans un gabarit
