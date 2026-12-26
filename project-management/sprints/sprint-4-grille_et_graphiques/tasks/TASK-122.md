# TASK-122 — Les quatre indicateurs de l'accueil, sans leur courbe

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-023 |
| Estimation | 3 h |
| Dépend de | TASK-121 |
| Créée le | 2026-12-26 |

## Description

Dérive de mes projets, marge à terminaison, facturé sur contrat, temps saisis — avec leur
sous-ligne chiffrée, comme la maquette.

**Les courbes de ces indicateurs ne sont pas livrées** : elles demandent un historique
hebdomadaire qui n'existe ni dans `docs/03` ni dans US-007, exactement comme la mini-courbe
« 8 semaines » de la liste (écart L5). Le manque est inscrit, pas contourné par un tracé
inventé.

## Fichiers à créer ou modifier

- `templates/acces/accueil_chef.html.twig`

## Critères de validation

- [ ] Les quatre indicateurs et leurs sous-lignes sont conformes à la maquette
- [ ] Aucune courbe n'est dessinée à partir de données qui n'existent pas
- [ ] L'écart est enregistré et daté dans `docs/04`
- [ ] Les chiffres viennent du calcul, jamais d'un texte figé

## Scénarios d'acceptation couverts

Lecture en moins de deux minutes
