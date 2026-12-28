# TASK-140 — Preuve rouge : un paquet non déclaré et une story sans décisions

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-139 |
| Créée le | 2026-12-27 |

## Description

Le critère mesurable de l'action 4, et le deuxième des cinq bloquants à devenir rouge. On ajoute
un paquet quelconque à `composer.json` sans le déclarér, on constate le rouge ; on retire le champ
d'une story, on constate le rouge ; on revient en arriere.

Le bloquant 4 du sprint 4 est précisément de cette nature : `US-036` aurait porte « ADR-06 » dans
son champ, et la contradiction aurait sauté aux yeux à la planification.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-5-garde-fous_et_decisions/daily-notes/`

## Critères de validation

- [ ] Un paquet non déclaré rend le contrôle rouge, sortie à l'appui
- [ ] Une story sans le champ rend le contrôle rouge
- [ ] Les deux états d'origine sont rétablis
- [ ] Les deux preuves sont notées dans les notes du sprint

## Scénarios d'acceptation couverts

Aucun : tâche de processus
