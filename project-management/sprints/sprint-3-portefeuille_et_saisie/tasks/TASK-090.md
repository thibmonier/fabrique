# TASK-090 — Écran de l'échéancier, les deux thèmes

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-012 |
| Estimation | 4 h |
| Dépend de | TASK-087 |
| Créée le | 2026-12-26 |

## Description

`design/maquettes/dashboard-finance.html` sert de référence de mise en forme : la
story est pour le directeur, et c'est la maquette la plus proche. S'en écarter demande de
le dire, pas de le faire en silence.

Un projet sans échéance reçoit un état vide explicite, pas un tableau à zéro ligne.

## Fichiers à créer ou modifier

- `templates/portefeuille/echeancier.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Mise en forme reprise de la maquette, les deux thèmes comparés
- [ ] Utilisable au clavier
- [ ] État vide explicite
- [ ] Les montants en retard sont colorés selon leur sens, pas selon leur signe

## Scénarios d'acceptation couverts

États de l'échéancier · Facturé d'avance · Retard critique · Aucune échéance
