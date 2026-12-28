# TASK-165 — Panther, clair et sombre : aucun cadre vide, bascule sans rechargement

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-024 |
| Estimation | 2 h |
| Dépend de | TASK-164 |
| Créée le | 2026-12-27 |

## Description

Le test ouvre l'accueil d'un chef de projet sans aucune alerte, dans les deux themes, et vérifie
qu'il porte les jalons et les échéances plutot qu'un cadre vide. Il vérifie aussi la bascule
lorsque la dernière alerte est résolue, sans rechargement complet.

Il relève les régions avec les mêmes outils que `MockupFidelityTest` : la mesure, pas le jugement.

## Fichiers à créer ou modifier

- `tests/Panther/HomeWithoutAlertTest.php`

## Critères de validation

- [ ] L'accueil sans alerte porte les jalons et les échéances, en clair et en sombre
- [ ] Aucune région vide n'est rendue
- [ ] La bascule se fait sans rechargement complet
- [ ] Le test provisionne son propre utilisateur, sans lire aucun compte de démonstration
- [ ] L'accueil du directeur est vérifié dans les deux thèmes, comme celui du chef de projet
- [ ] Les deux états vides sont vérifiés, avec leur raison affichée

## Scénarios d'acceptation couverts

Aucun projet ne dérive ; Alertes résolues en cours de journée ; Accueil du directeur sans décision ; Aucun jalon ni échéance à venir ; Aucun projet du tout
