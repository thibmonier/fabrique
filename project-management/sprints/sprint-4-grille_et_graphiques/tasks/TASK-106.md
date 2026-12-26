# TASK-106 — Les titres de page énoncent un constat

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-035 |
| Estimation | 3 h |
| Dépend de | TASK-105 |
| Créée le | 2026-12-26 |

## Description

« Staffing prévu » devient « Il manque N jours de staffing sur 8 semaines ». « Accueil du
chef de projet » devient « N alertes sur vos M projets ». Les maquettes validées le
24/12/2026 titrent ainsi leurs pages et leurs graphiques.

**Nuance à tenir** : une carte posée sur un tableau garde un titre descriptif (« Les 12
projets actifs »). La reconvergence du 26/12/2026 a retiré des titres-constats posés sur
des cartes de tableau ; elle ne visait pas les titres de page.

## Fichiers à créer ou modifier

- `templates/acces/accueil_chef.html.twig`
- `templates/portefeuille/staffing.html.twig`
- `templates/portefeuille/liste.html.twig`
- `templates/portefeuille/echeancier.html.twig`

## Critères de validation

- [ ] Chaque titre de page énonce un fait, chiffré quand il y en a un
- [ ] Un écran sans rien à signaler a tout de même un titre qui le dit
- [ ] Les titres de carte posée sur un tableau restent descriptifs
- [ ] Les chiffres des titres viennent du calcul, jamais d'un texte figé

## Scénarios d'acceptation couverts

Un titre de page qui n'énonce rien
