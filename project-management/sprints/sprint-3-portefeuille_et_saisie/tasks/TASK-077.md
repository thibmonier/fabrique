# TASK-077 — Droits de la liste, prouvés par mutation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-009 |
| Estimation | 2 h |
| Dépend de | TASK-074 |
| Créée le | 2026-12-26 |

## Description

Le périmètre est une règle de droits, pas un filtre d'affichage : un chef de projet
voit ses quatre projets, le directeur les douze. La règle 05 impose la même vérification
à l'écran, par l'API et pour les exports.

La mutation est le seul test qui vaut : retirer la porte et constater qu'au moins un test
échoue. La mutation M6b, qui survit depuis `US-005`, rappelle ce qu'un test de droits non
muté ne prouve pas.

## Fichiers à créer ou modifier

- `tests/Acces/ProjectListAccessTest.php`

## Critères de validation

- [ ] Un test par profil, écran et API
- [ ] Mutation : retirer la porte fait échouer au moins un test, et c'est constaté
- [ ] Un projet hors périmètre ne fuit ni par le tri ni par le décompte

## Scénarios d'acceptation couverts

Tri par dérive par défaut · Le directeur voit les douze projets
