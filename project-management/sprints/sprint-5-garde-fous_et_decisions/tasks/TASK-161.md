# TASK-161 — Preuve : un commit documentaire passe sans la suite, un commit de code l'exécute

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-038 |
| Estimation | 2 h |
| Dépend de | TASK-159, TASK-160 |
| Créée le | 2026-12-27 |

## Description

La mesure de `US-038`. On pousse un commit qui ne touche qu'un document, on constate que la suite
est sautée et on relève la durée ; on pousse un commit qui touche `src/`, on constate qu'elle
tourne. Les deux numéros d'exécution sont notes.

Sans cette preuve, la détection de périmètre est une condition dans un fichier YAML dont personne
ne sait si elle classe correctement.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-5-garde-fous_et_decisions/daily-notes/`

## Critères de validation

- [ ] Un commit documentaire saute la suite, numéro d'exécution à l'appui
- [ ] Un commit de code l'exécute
- [ ] Les deux durées sont relevées et comparées à la mesure du 27/12/2026
- [ ] Les chiffres portent leur commande, selon la règle de méthode de TASK-144

## Scénarios d'acceptation couverts

Un changement de code est vérifié en parallèle ; La détection de périmètre se trompe
