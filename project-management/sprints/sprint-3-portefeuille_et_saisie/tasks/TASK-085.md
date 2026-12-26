# TASK-085 — Droits de la saisie, prouvés par mutation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-011 |
| Estimation | 2 h |
| Dépend de | TASK-082 |
| Créée le | 2026-12-26 |

## Description

Qui peut saisir, qui peut ajuster, et qui ne peut ni l'un ni l'autre. Le directeur
ajuste n'importe quel projet, le chef de projet seulement les siens.

Mutation obligatoire : dégrader la porte et constater l'échec. Sans cela le test prouve
que la page répond, pas qu'elle protège.

## Fichiers à créer ou modifier

- `tests/Acces/RemainingWorkAccessTest.php`

## Critères de validation

- [ ] Un test par profil, saisie et ajustement
- [ ] Mutation : dégrader la porte fait échouer au moins un test, et c'est constaté
- [ ] Un projet hors périmètre ne peut pas être saisi, même par identifiant deviné

## Scénarios d'acceptation couverts

Ajustement par le directeur
