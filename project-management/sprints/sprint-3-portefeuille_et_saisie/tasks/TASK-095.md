# TASK-095 — Écran du staffing d'après sa maquette

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-013 |
| Estimation | 4 h |
| Dépend de | TASK-093 |
| Créée le | 2026-12-26 |

## Description

`design/maquettes/dashboard-staffing.html` est la référence. Huit colonnes de semaines
tiennent mal sur un écran étroit : la maquette a tranché, la suivre.

Le ferme et le provisoire se distinguent autrement que par la seule couleur — un motif ou
un libellé — sinon l'information est perdue pour qui ne distingue pas ces teintes
(`docs/04`, accessibilité).

## Fichiers à créer ou modifier

- `templates/portefeuille/staffing.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Conforme à la maquette, les deux thèmes comparés
- [ ] Ferme et provisoire distingués autrement que par la couleur seule
- [ ] Utilisable au clavier
- [ ] État vide explicite quand aucune affectation n'existe

## Scénarios d'acceptation couverts

Huit semaines de staffing · Aucun motif d'absence · Aucune affectation
