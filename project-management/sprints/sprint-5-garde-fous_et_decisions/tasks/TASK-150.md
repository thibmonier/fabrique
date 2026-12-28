# TASK-150 — Droits et absence de coût du graphique de consommation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-149 |
| Créée le | 2026-12-27 |

## Description

Le volet technique de l'action 10, exige par l'audit. Le graphique de consommation est rendu côté
serveur : il faut prouver qu'il respecte les droits comme le reste de l'écran (un chef de projet ne
voit que ses projets) et qu'il n'ajoute pas de requête par point tracé.

Le second point n'est pas théorique : un graphique rendu en Twig peut interroger la base à chaque
boucle sans que rien ne le signale.

## Fichiers à créer ou modifier

- `tests/Acces/ChartAccessTest.php`
- `tests/Performance/ChartQueryCountTest.php`

## Critères de validation

- [ ] Un chef de projet ne voit le graphique que pour ses projets
- [ ] Un directeur le voit pour tous
- [ ] Le nombre de requêtes ne croît pas avec le nombre de points tracés
- [ ] Les deux tests échouent si la restriction de droits est retirée

## Scénarios d'acceptation couverts

Aucun : tâche de processus
