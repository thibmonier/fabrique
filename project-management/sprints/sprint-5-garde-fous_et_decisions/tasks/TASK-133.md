# TASK-133 — Le plan de requête de l'échéancier utilise l'index

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-132 |
| Créée le | 2026-12-27 |

## Description

Une migration qui crée un index ne prouve pas que la requête s'en sert. Le test exécute
`EXPLAIN` sur la requête réelle de l'échéancier et échoue si le plan montre un parcours séquentiel
de `echeances`.

C'est la forme retenue pour l'index sur `temps` : elle a permis de constater que l'index etait
utilise, au lieu de le supposer.

## Fichiers à créer ou modifier

- `tests/Performance/EcheancierQueryPlanTest.php`

## Critères de validation

- [ ] Le test lit le plan de la requête de l'échéancier
- [ ] Il échoue si le plan ne nomme pas l'index
- [ ] Il ne dépend d'aucun volume de donnees particulier
- [ ] Retirer l'index de la migration rend le test rouge

## Scénarios d'acceptation couverts

Aucun : tâche de processus
