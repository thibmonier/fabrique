# TASK-084 — Historique du lot : valeur, auteur, date

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-011 |
| Estimation | 2 h |
| Dépend de | TASK-083 |
| Créée le | 2026-12-26 |

## Description

Les saisies successives d'un lot, chacune avec son auteur et sa date. L'historique est
une lecture : il ne réécrit rien.

Un ajustement du directeur apparaît comme venant de lui, ce qui est le critère du
troisième scénario — et la raison pour laquelle `auteur_id` est en base.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`

## Critères de validation

- [ ] Chaque valeur apparaît avec son auteur et sa date
- [ ] Un ajustement du directeur est identifiable comme tel
- [ ] Aucun identifiant technique affiché à la place d'un nom

## Scénarios d'acceptation couverts

Historique conservé · Ajustement par le directeur
