# TASK-158 — docs/05 : la détection de périmètre et la parallélisation de la CI

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | US-038 |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Première tâche de `US-038`, et la règle 3 : la spécification d'abord. La scission du 27/12/2026 a
ramène la CI de 1 h 18 à 4 minutes sur une pull request ; il reste deux parts de la story, que le
Product Owner a demandées le 27/12/2026 : qu'un changement purement documentaire n'execute pas la
suite complète, et que les contrôles indépendants tournent en parallèle.

`docs/05` doit dire ce que « purement documentaire » veut dire, chemin par chemin, et ce que la
règle expose : un changement mal classe passerait sans test.

## Fichiers à créer ou modifier

- `docs/05-architecture.md`

## Critères de validation

- [ ] Les chemins considérés comme documentaires sont énumérés, pas sous-entendus
- [ ] Ce que la règle expose est écrit : un classement faux laisse passer du code
- [ ] La forme de la parallélisation est décrite
- [ ] Écrite avant le code, comme l'exige la règle 3

## Scénarios d'acceptation couverts

Un changement de documentation seule ; Un changement de maquette seule
