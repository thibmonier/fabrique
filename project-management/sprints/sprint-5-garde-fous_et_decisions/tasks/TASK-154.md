# TASK-154 — check-calculation-location.php : un calcul hors src/Pilotage devient rouge

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-152 |
| Créée le | 2026-12-27 |

## Description

Le garde-fou qui fait du bloquant 3 un bloquant que la CI voit — le quatrième des cinq. Le contrôle
vérifie que chaque règle nommée dans `docs/02` a son unique implémentation sous `src/Pilotage`, et
échoue en nommant la règle et le fichier fautif.

Il répond à la question centrale du sprint : aujourd'hui, rien n'empeche d'écrire un calcul dans un
contrôleur, et c'est arrive deux fois en quatre sprints sans que la CI bronche.

## Fichiers à créer ou modifier

- `scripts/ci/check-calculation-location.php`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Le contrôle lit les règles nommées dans `docs/02`
- [ ] Il échoue si une règle a une implémentation hors `src/Pilotage`
- [ ] Il nomme la règle et le fichier
- [ ] Réécrire l'écart de marge dans `src/Web` le rend rouge, vérifie à la main

## Scénarios d'acceptation couverts

Aucun : tâche de processus
