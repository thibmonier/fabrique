# TASK-151 — docs/02 porte l'écart de marge et la part facturée

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Bloquant 3 du sprint 4, toujours ouvert, et la règle 3 du projet : la spécification d'abord.
L'audit technique a trouvé deux règles de calcul écrites dans `src/Web` — l'écart de marge dans
`HomeFiguresService.php:60`, la part facturée dans `ProjectSheetBuilder.php:64` — alors que
`CLAUDE.md` exige qu'une règle vive à un seul endroit.

Avant de déplacer le code, `docs/02` doit porter les deux formules : sans cela, le déplacement
n'est qu'un rangement, et rien n'empeche la prochaine de naître au même endroit.

## Fichiers à créer ou modifier

- `docs/02-regles-de-calcul.md`

## Critères de validation

- [ ] Les deux formules sont écrites, avec leurs entrées et leur arrondi
- [ ] Leur cas limite est dit : division par zéro, donnee absente
- [ ] Leur résultat attendu est ajouté à `data/resultats_attendus.json`
- [ ] Écrites avant le déplacement du code, comme l'exige la règle 3

## Scénarios d'acceptation couverts

Aucun : tâche de processus
