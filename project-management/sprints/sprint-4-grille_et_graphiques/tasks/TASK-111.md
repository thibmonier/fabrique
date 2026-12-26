# TASK-111 — Le tracé SVG du graphique de consommation

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-036 |
| Estimation | 5 h |
| Dépend de | TASK-110 |
| Créée le | 2026-12-26 |

## Description

Repris de `fiche-projet.html`, validée le 24/12/2026 : courbe du consommé, pointillé du
vendu, courbe d'atterrissage, repère « aujourd'hui », axes datés. Le SVG est écrit par le
serveur dans un composant Twig — **13 `<svg>`, zéro `<canvas>`, zéro `<script>` dans la
maquette** : la faisabilité est établie, il s'agit de paramétrer un tracé, pas d'intégrer
une bibliothèque.

## Fichiers à créer ou modifier

- `templates/components/ConsumptionChart.html.twig`
- `src/Web/Portfolio/ChartGeometry.php`

## Critères de validation

- [ ] Le tracé correspond à la maquette, comparé par capture
- [ ] Aucune dépendance ajoutée : ni Node, ni bibliothèque de graphiques
- [ ] `role="img"` et `aria-label` qui énonce le constat
- [ ] Le repère « aujourd'hui » suit la date de référence injectée, jamais l'horloge

## Scénarios d'acceptation couverts

La consommation cumulée face au vendu · Jamais une image seule
