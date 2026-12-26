# TASK-083 — Formulaire de saisie par lot sur la fiche projet

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-011 |
| Estimation | 4 h |
| Dépend de | TASK-081 |
| Créée le | 2026-12-26 |

## Description

La saisie vit sur la fiche projet, à côté du détail de calcul livré par `US-006`.
`templates/acces/projet.html.twig` est un fichier partagé : cette tâche est la seule de
la story à y écrire.

L'effet doit être visible aussitôt : l'atterrissage et la marge se recalculent. Turbo est
disponible depuis `fb38de2` ; un rechargement complet est acceptable pour le prototype,
mais il doit rester utilisable au clavier.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Conforme à la maquette dans les deux thèmes
- [ ] Utilisable au clavier de bout en bout, erreurs comprises
- [ ] L'atterrissage et la marge affichés changent après la saisie
- [ ] Le message d'erreur est rattaché au champ pour un lecteur d'écran

## Scénarios d'acceptation couverts

Saisie sur un lot · Valeur négative
