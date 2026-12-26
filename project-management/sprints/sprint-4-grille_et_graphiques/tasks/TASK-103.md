# TASK-103 — Tests de composition : rangée d'indicateurs, deux colonnes, écran étroit

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-035 |
| Estimation | 4 h |
| Dépend de | — |
| Créée le | 2026-12-26 |

## Description

Les tests avant le code, et la phase rouge **constatée**, pas supposée. Ils mesurent la
composition dans un vrai navigateur : une seule rangée d'indicateurs sans trou en 1440 px,
la découpe deux tiers / un tiers, une colonne en 390 px sans défilement horizontal hors
tableau, et aucune carte dont la zone vide sous le contenu dépasse la moitié de sa hauteur.

C'est la mesure qui manquait : les tests d'écran existants comparent des textes et des
contrastes, jamais une structure. Rien n'aurait attrapé le trou de la fiche projet.

## Fichiers à créer ou modifier

- `tests/Panther/LayoutCompositionTest.php`

## Critères de validation

- [ ] La phase rouge est constatée et sa valeur reportée dans le commit
- [ ] Une rangée d'indicateurs, mesurée par la position verticale des cartes
- [ ] Deux tiers / un tiers, mesurés en largeur réelle
- [ ] Une colonne en 390 px, sans défilement horizontal hors tableau
- [ ] Aucune carte dont le vide sous le contenu dépasse la moitié de sa hauteur

## Scénarios d'acceptation couverts

Une rangée d'indicateurs sans trou · Deux colonnes inégales · Une colonne en écran étroit · Une carte d'indicateur isolée
