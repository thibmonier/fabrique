# TASK-039 — Les seuils de statut deviennent des paramètres

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 4 h |
| Dépend de | TASK-038 |
| Créée le | 2026-12-25 |

## Description

`docs/02` dit : « Les seuils sont des paramètres, pas des constantes dans le code. »
`src/Pilotage/DriftThreshold.php` les code en dur et porte déjà un commentaire
`shortcut:` annonçant cette tâche. Il est absorbé, pas doublé.

Les six critères lisent leurs seuils d'une structure passée en argument, pour que le code
de calcul reste du PHP pur sans conteneur ni configuration (règle des modules).

## Fichiers à créer ou modifier

- `src/Pilotage/DriftThreshold.php`
- `src/Pilotage/StatusThresholds.php`
- `config/packages/pilotage.yaml`
- `src/Web/Portfolio/`

## Critères de validation

- [ ] Plus aucun seuil littéral dans `src/Pilotage`
- [ ] `src/Pilotage` ne dépend ni du conteneur ni de la configuration
- [ ] Le commentaire `shortcut:` de `DriftThreshold` disparaît avec sa cause
- [ ] Changer un seuil en configuration change le statut, prouvé par un test
