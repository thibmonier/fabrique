# TASK-050 — Anomalies nommées et leur niveau de gravité

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-004 |
| Estimation | 4 h |
| Dépend de | TASK-049 |
| Créée le | 2026-12-25 |

## Description

Une anomalie porte un type, un niveau et un message en français. « Ligne 42 invalide » ne dit
pas quoi corriger ; « Ligne 42 : le projet P099 n'existe pas » le dit.

Le niveau distingue ce qui bloque la ligne de ce qui la laisse passer avec une réserve :
`US-003` a déjà posé que le doublon exact est ignoré, pas rejeté.

## Fichiers à créer ou modifier

- `src/Integration/Import/Finding.php`
- `src/Integration/Import/FindingLevel.php`

## Critères de validation

- [ ] Chaque anomalie porte son type, son niveau, sa ligne et un message en français
- [ ] Le message nomme la donnée en cause, pas seulement le numéro de ligne
- [ ] Une anomalie bloquante et une anomalie tolérée se distinguent par leur niveau
