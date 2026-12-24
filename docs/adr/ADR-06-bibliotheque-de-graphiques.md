# ADR-06 — Bibliothèque de graphiques

- **Statut** : **proposé — décision non prise, comparaison à mener**
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, DES-03, DES-04, DES-05, `docs/04-design-system.md`

## Contexte

C'est le seul ADR de `docs/05-architecture.md` sans position de départ : la
spécification demande de comparer, elle ne propose rien. Trancher ici, sans
comparaison réelle, reviendrait à décider en silence ce que la spécification a
explicitement laissé ouvert.

## Décision

**Aucune.** Cet ADR reste ouvert jusqu'à ce que la comparaison ci-dessous ait
été menée sur les maquettes réelles.

## Critères, et ce qu'ils exigent

| Critère | Exigence | Source |
| --- | --- | --- |
| Barres empilées | Présentes dans les maquettes de dashboard | `docs/05`, `design/maquettes/` |
| Nuage de points | Présent dans les maquettes de dashboard | `docs/05`, `design/maquettes/` |
| Accessibilité | Utilisable au clavier, contraste d'au moins 3:1 avec le fond | FR-033, NFR-015, NFR-016 |
| Poids | Critère explicite de la spécification | `docs/05` |
| Thème clair forcé | Rendu clair par défaut **même en thème sombre**, avec une option séparée | FR-032 |
| Palette par thème | Palette définie par le projet, pas celle de la bibliothèque | FR-033 |
| Export et impression | Même rendu en clair quel que soit le thème de l'application | FR-034 |
| Licence | Dépendance publique, licence déclarée | Règle 2 de `CLAUDE.md` |

## Ce qui pèse le plus

Deux exigences ne sont pas des réglages courants et méritent d'être éprouvées
avant tout choix : le **rendu clair forcé sous thème sombre** (FR-032) et
l'**export en clair** (FR-034). Beaucoup de bibliothèques lient leur thème à
celui de la page ; obtenir l'inverse peut demander de réécrire leur thème
entier.

## Conséquence de l'attente

Le lot 2 de l'ordre de réalisation — dashboard Projets et fiche projet —
dépend de cette décision. Elle est donc à prendre pendant le lot 1, « Socle et
calculs », et non plus tard. C'est le risque R-11.

## Méthode proposée

Construire une maquette jetable d'un seul graphique du dashboard, en thème
sombre, avec deux ou trois candidats, et vérifier les huit critères ci-dessus.
Mesurer le poids livré. Puis rédiger la décision ici.
