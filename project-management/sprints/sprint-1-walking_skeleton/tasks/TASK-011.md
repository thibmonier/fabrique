# TASK-011 — Lecture du format CSV commun

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-003 |
| Estimation | 4 h |
| Dépend de | TASK-010 |

## Description

UTF-8, séparateur `;`, décimales avec un point, dates `AAAA-MM-JJ`, semaine désignée par la date de son lundi (ADR-04).

## Fichiers à créer ou modifier

- `src/Integration/Csv/`

## Critères de validation

- [ ] Une date invalide produit un rejet de ligne, pas une exception non gérée
