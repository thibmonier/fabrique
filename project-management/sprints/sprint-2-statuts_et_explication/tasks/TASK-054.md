# TASK-054 — Étendre la parité écran / API aux opérations du sprint 2

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-034 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

`ChannelParityTest` compare aujourd'hui 5 opérations sur 4 acteurs. Le sprint 2 en ajoute :
statut, historique, rapport d'anomalies, détail du calcul des marges.

Le test est écrit avant le code des deux canaux, pour que les écarts apparaissent au lieu
d'être découverts en relecture.

## Fichiers à créer ou modifier

- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [ ] Chaque opération du sprint 2 est comparée sur les quatre acteurs
- [ ] Les écarts constatés sont listés, pas corrigés dans ce test
- [ ] Le test échoue avant TASK-055, et l'échec est constaté
