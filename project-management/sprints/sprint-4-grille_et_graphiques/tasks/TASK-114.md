# TASK-114 — Le tracé SVG du graphique de staffing

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-036 |
| Estimation | 4 h |
| Dépend de | TASK-113 |
| Créée le | 2026-12-26 |

## Description

Barres empilées ferme / provisoire et trait du besoin, repris de la carte « Il manque 30
jours de staffing sur 8 semaines » de `fiche-projet.html`. Les en-têtes de semaine suivent
le format validé « S3 », sans zéro de remplissage.

## Fichiers à créer ou modifier

- `templates/components/StaffingChart.html.twig`

## Critères de validation

- [ ] Le tracé correspond à la maquette, comparé par capture
- [ ] Le besoin se distingue des affectations par sa forme, pas seulement par sa couleur
- [ ] Format de semaine « S3 », sans zéro
- [ ] `role="img"` et `aria-label` qui énonce le constat

## Scénarios d'acceptation couverts

Le staffing par semaine · Jamais une image seule
