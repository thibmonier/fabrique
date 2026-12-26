# TASK-104 — La grille, déclarée une seule fois dans app.css

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-035 |
| Estimation | 4 h |
| Dépend de | TASK-103 |
| Créée le | 2026-12-26 |

## Description

Trois règles, et pas une de plus : une rangée d'indicateurs à nombre fixe de colonnes, une
découpe deux tiers / un tiers, et `align-items: start` pour qu'une carte s'arrête à son
contenu. Elles remplacent le `repeat(auto-fit, minmax(220px, 1fr))` qui fabrique la rangée
de quatre puis celle de deux dès qu'un écran porte six cartes.

La grille s'écrit ici et nulle part ailleurs : une story qui refabrique sa mise en page
rouvre la dérive que ce sprint ferme.

## Fichiers à créer ou modifier

- `assets/styles/app.css`

## Critères de validation

- [ ] La rangée d'indicateurs ne laisse pas de carte orpheline étirée
- [ ] Une carte s'arrête à la hauteur de son contenu
- [ ] Aucune nouvelle dépendance : ni Node, ni bibliothèque, ni étape de construction
- [ ] Les règles remplacées sont retirées, pas doublées

## Scénarios d'acceptation couverts

Une rangée d'indicateurs sans trou · Deux colonnes inégales · Une carte d'indicateur isolée
