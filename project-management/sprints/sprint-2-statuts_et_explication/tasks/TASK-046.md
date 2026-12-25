# TASK-046 — Pastille de statut et ses motifs sur la fiche projet

| | |
| --- | --- |
| Type | `[FE-WEB]` Frontend Web |
| User story | US-007 |
| Estimation | 6 h |
| Dépend de | TASK-043 |
| Créée le | 2026-12-25 |

## Description

La maquette `design/maquettes/fiche-projet.html` porte une pastille « Critique » que l'écran
livré n'a pas. Elle revient ici, avec les motifs qui l'expliquent.

La couleur suit `docs/04`, section « Chiffres et couleur » : c'est le sens du chiffre qui
décide, jamais son signe. Le statut ne doit pas être porté par la seule couleur, sinon il
disparaît pour qui ne la distingue pas.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Pastille et motifs conformes à la maquette, en thème clair et sombre
- [ ] Le statut est lisible sans la couleur : un mot le nomme
- [ ] Les motifs sont en français, et chacun cite le critère qui l'a déclenché
- [ ] Écran utilisable au clavier, vérifié par un test Panther
