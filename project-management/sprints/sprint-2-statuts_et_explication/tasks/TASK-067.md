# TASK-067 — Cartes Marge vendue et Marge à terminaison

| | |
| --- | --- |
| Type | `[FE-WEB]` Frontend Web |
| User story | US-006 |
| Estimation | 4 h |
| Dépend de | TASK-066 |
| Créée le | 2026-12-25 |

## Description

Les deux marges sont déjà calculées par `src/Pilotage` et exposées par l'API depuis `US-005` :
il reste à les afficher. L'écran lit le service existant, il ne recalcule rien.

La couleur suit `docs/04` : c'est le sens du chiffre qui décide. Une marge sous son seuil se
lit en rouge, une marge négative aussi, mais pas parce qu'elle est négative.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Les deux cartes sont conformes à la maquette, en thème clair et sombre
- [ ] Aucun calcul dans le gabarit ni dans le contrôleur
- [ ] Une marge non calculable affiche son motif, pas un tiret muet
- [ ] La couleur ne porte jamais seule l'information
