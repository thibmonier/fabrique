# TASK-134 — docs/05 : ce que l'emploi image de production vérifie, et .dockerignore en liste blanche

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 3 de la rétrospective, et la règle 3 du projet : la spécification d'abord. Le bloquant 1
du sprint 4 est corrigé, mais `.dockerignore` reste une liste noire : tout fichier nouveau entre
dans l'image sauf si quelqu'un pense à l'exclure. Une liste blanche inverse la charge de la preuve.

`docs/05` doit dire ce que l'emploi vérifie (`/sante`, `/connexion`, un actif servi) et pourquoi
il construit depuis `git archive` et non depuis le poste : c'est la seule forme qui a reproduit
le défaut du 27/12/2026.

## Fichiers à créer ou modifier

- `docs/05-architecture.md`

## Critères de validation

- [ ] La section dit ce que l'emploi construit et ce qu'il vérifie
- [ ] Elle justifie `git archive` plutot que le répertoire de travail
- [ ] Elle acte le passage de `.dockerignore` en liste blanche, date
- [ ] Écrite avant le code, comme l'exige la règle 3

## Scénarios d'acceptation couverts

Aucun : tâche de processus
