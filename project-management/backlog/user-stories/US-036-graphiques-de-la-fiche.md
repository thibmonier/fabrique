# US-036 — Les deux graphiques de la fiche projet, en SVG servi par le serveur

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **voir la consommation cumulée face au vendu, et le staffing semaine par semaine**,
> afin de **voir la dérive s'installer au lieu de la déduire de deux nombres**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- La courbe de consommation projette-t-elle jusqu'à la fin, comme la maquette, ou s'arrête-t-elle à aujourd'hui ?
- Le repère « aujourd'hui » suit-il la date de référence injectée, ou la date d'arrêté de l'import ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Graphiques de la fiche projet
  Scénario: La consommation cumulée face au vendu
    Étant donné le projet P001 et le jeu fictif
    Quand j'ouvre sa fiche
    Alors un graphique montre la consommation cumulée, le vendu et l'atterrissage
    Et sa ligne de référence porte le budget vendu
    Et son titre énonce un constat
```

### Scénarios alternatifs

```gherkin
Scénario: Le staffing par semaine
    Étant donné le même projet
    Quand j'ouvre sa fiche
    Alors un graphique montre le ferme, le provisoire et le besoin sur huit semaines
    Et sa légende nomme les trois séries
```

```gherkin
Scénario: Lisible en thème sombre
    Étant donné l'application en thème sombre
    Quand j'ouvre la fiche
    Alors chaque série garde un contraste d'au moins 3:1 avec le fond du graphique
```

### Scénarios d'erreur

```gherkin
Scénario: Aucune semaine consommée
    Étant donné un projet sans aucun temps saisi
    Quand j'ouvre sa fiche
    Alors le graphique n'est pas affiché
    Et une phrase dit ce qui le fera apparaître
```

```gherkin
Scénario: Jamais une image seule
    Étant donné un graphique affiché
    Quand un lecteur d'écran le parcourt
    Alors il énonce le constat du graphique
    Et les mêmes chiffres restent lisibles hors du graphique
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Deux graphiques **en SVG écrit par le serveur**, repris de `fiche-projet.html`, **validée le 24/12/2026** : « L'atterrissage dépasse le vendu depuis décembre » (jours cumulés, pointillé du vendu, repère « aujourd'hui ») et « Il manque 30 jours de staffing sur 8 semaines » (ferme, provisoire, besoin). Chaque graphique porte un `role="img"` et un `aria-label` qui énonce le constat |
| API | Sans objet — les chiffres sont déjà exposés par `/api/projets/{id}` et `/api/projets/{id}/staffing` |
| Persistance | Aucune migration : la consommation hebdomadaire vient de `temps`, le staffing de `affectations` et `besoins` |

## Notes techniques

- **Faisabilité établie, non supposée** : les maquettes validées comptent 13 `<svg>` sur la fiche,
  23 sur l'accueil et 47 sur le tableau de bord, pour **zéro `<canvas>` et zéro `<script>`**. Les
  graphiques sont donc reproductibles en Twig, sans Node, sans bibliothèque et sans étape de
  construction : on paramètre le tracé avec les chiffres que l'application calcule déjà.
- Les couleurs de série viennent de `theme.css` ; les jetons `--chart-*` ne suivent pas le thème
  sombre aujourd'hui, ce que l'audit UI du 26/12/2026 a mesuré. US-017 porte ce sujet.
- Un graphique ne remplace jamais un chiffre : la règle 6 du CLAUDE.md impose que l'application
  calcule, et les mêmes valeurs restent lisibles en texte.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-035 |
| Bloque | US-017 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-035 pour la composition |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Premier graphique de l'application : sans lui, un outil de pilotage se lit comme une base de données |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-002, FR-006, NFR-016, NFR-017}

**Tech Spec**: § 6 Interface
