# TASK-163 — Jalons à venir et échéances dans la même réponse

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-024 |
| Estimation | 2 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Première tâche de `US-024`. Le critère de la story est que la même réponse porte les jalons et les
échéances, pour que l'écran et l'API disent la même chose — règle 5 du projet.

Le cas sans alerte n'est pas un cas d'erreur : c'est le cas normal d'un portefeuille sain, et il
doit produire du contenu utile plutot qu'un cadre vide.

La story porte deux états vides distincts, que le critère nominal ne dit pas : un portefeuille
sans jalon ni échéance, et un chef de projet sans aucun projet. Le second n'est pas une variante du
premier : l'un dit « rien à venir », l'autre « aucun projet ».

## Fichiers à créer ou modifier

- `src/Web/Portfolio/HomeAlertsService.php`
- `src/Web/Portfolio/HomeFiguresService.php`

## Critères de validation

- [ ] La réponse porte les prochains jalons et les échéances à venir
- [ ] Le cas sans aucune alerte est traite explicitement, pas par défaut
- [ ] L'écran et l'API lisent la même source
- [ ] Aucun calcul nouveau n'est écrit hors de `src/Pilotage`
- [ ] Un portefeuille sans jalon ni échéance produit un état vide explicite, avec sa raison
- [ ] Un chef de projet sans aucun projet produit un état vide explicite

## Scénarios d'acceptation couverts

Aucun projet ne dérive ; Aucun jalon ni échéance à venir ; Aucun projet du tout
