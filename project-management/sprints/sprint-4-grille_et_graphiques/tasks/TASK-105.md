# TASK-105 — Appliquer la grille aux six écrans existants, sans toucher à leur contenu

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-035 |
| Estimation | 4 h |
| Dépend de | TASK-104 |
| Créée le | 2026-12-26 |

## Description

Accueil, liste, fiche, échéancier, staffing et imports héritent de la composition. Aucun
chiffre, aucun libellé, aucune route ne change : seule la mise en page bouge. Les tests
existants de ces écrans doivent rester verts sans être modifiés — s'ils cassent, c'est que
le contenu a bougé.

## Fichiers à créer ou modifier

- `templates/_shell.html.twig`
- `templates/acces/projet.html.twig`
- `templates/acces/accueil_chef.html.twig`
- `templates/acces/accueil_directeur.html.twig`
- `templates/portefeuille/liste.html.twig`
- `templates/portefeuille/echeancier.html.twig`
- `templates/portefeuille/staffing.html.twig`

## Critères de validation

- [ ] Les six écrans portent la grille
- [ ] Aucun test d'écran existant n'est modifié, et tous restent verts
- [ ] `asset-map:compile` relancé, sinon le navigateur sert un hachage périmé
- [ ] Clair et sombre vérifiés tous les deux

## Scénarios d'acceptation couverts

Une colonne en écran étroit · Deux colonnes inégales
