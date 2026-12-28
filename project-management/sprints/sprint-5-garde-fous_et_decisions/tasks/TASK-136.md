# TASK-136 — Preuve rouge : l'ancien .dockerignore rend l'emploi image de production rouge

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-135 |
| Créée le | 2026-12-27 |

## Description

Le critère mesurable de l'action 3. On réintroduit le `.dockerignore` d'avant `2a7b3d8` sur une
branche jetable, on lance l'emploi, on constate qu'il devient rouge, puis on revient en arriere.
Sans cette preuve, l'emploi est une ligne de configuration dont personne ne sait si elle arrête
quoi que ce soit.

La rétrospective du sprint 4 est explicite : zéro des cinq bloquants n'a été vu par la CI. Celui-ci
est le premier des cinq à devenir rouge, et la preuve est la seule façon de le savoir.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-5-garde-fous_et_decisions/daily-notes/`

## Critères de validation

- [ ] L'emploi devient rouge avec l'ancien `.dockerignore`, journal à l'appui
- [ ] Le numéro de l'exécution rouge est noté dans les notes du sprint
- [ ] L'état d'origine est rétabli, et l'emploi redevient vert
- [ ] Aucune branche jetable ne subsiste

## Scénarios d'acceptation couverts

Aucun : tâche de processus
