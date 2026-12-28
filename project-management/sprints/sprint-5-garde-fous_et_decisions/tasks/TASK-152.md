# TASK-152 — Les deux règles quittent src/Web pour src/Pilotage

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-151 |
| Créée le | 2026-12-27 |

## Description

Le déplacement lui-même. L'écart de marge et la part facturée rejoignent `src/Pilotage`, en PHP
pur, sans base ni framework, et `src/Web` les appelle au lieu de les recalculer. L'écran, l'API et
les exports partagent alors la même implémentation, comme l'exige `CLAUDE.md`.

Les chiffres affichés ne doivent pas bouger d'un centime : si un test d'écran casse, c'est que les
deux implémentations divergeaient, ce qui est en soi le défaut à corriger.

## Fichiers à créer ou modifier

- `src/Pilotage/MarginGap.php`
- `src/Pilotage/BilledShare.php`
- `src/Web/Portfolio/HomeFiguresService.php`
- `src/Web/Portfolio/ProjectSheetBuilder.php`

## Critères de validation

- [ ] Les deux règles vivent sous `src/Pilotage`, sans dépendance à Doctrine ni à Symfony
- [ ] `src/Web` les appelle, et ne porte plus aucun calcul
- [ ] Aucun chiffre affiche ne change
- [ ] Deptrac reste vert

## Scénarios d'acceptation couverts

Aucun : tâche de processus
