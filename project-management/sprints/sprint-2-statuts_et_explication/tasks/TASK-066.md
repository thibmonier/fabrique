# TASK-066 — Tests d'affichage des marges et du détail du calcul

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-006 |
| Estimation | 3 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

La fiche projet n'affiche aujourd'hui aucune marge : `grep -c -i 'marge'` sur son gabarit
rend zéro. Les tests le constatent avant que le code ne le corrige.

Ils couvrent aussi le cas « non calculable » livré au sprint 1 : une marge inconnue doit se
lire comme inconnue, pas comme zéro.

## Fichiers à créer ou modifier

- `tests/Functional/ProjectMarginsTest.php`

## Critères de validation

- [ ] Les tests échouent avant le code, et l'échec est constaté
- [ ] Une marge non calculable est distinguée d'une marge à zéro
- [ ] Le détail du calcul est vérifié, pas seulement la présence du chiffre
