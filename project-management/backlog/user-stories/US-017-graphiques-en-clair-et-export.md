# US-017 — Graphiques en clair forcé, palette par thème et export en clair

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-002 Directeur |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-5 |

## Card

> En tant que **directeur**,
> je veux **que les graphiques restent lisibles en thème sombre et s'exportent toujours en clair**,
> afin de **partager une capture ou une impression sans retravailler les couleurs**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- L'option « graphiques en sombre » est-elle par utilisateur ou par écran ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Thème des graphiques
  Scénario: Fond clair forcé en thème sombre
    Étant donné l'application en thème sombre
    Quand j'affiche un graphique
    Alors son fond reste clair
    Et sa palette est celle définie pour le thème clair
```

### Scénarios alternatifs

```gherkin
Scénario: Option de passage en sombre
    Étant donné l'application en thème sombre
    Quand j'active l'option de graphiques sombres
    Alors les graphiques passent en sombre avec la palette prévue pour ce thème
```

```gherkin
Scénario: Export en clair depuis le thème sombre
    Étant donné l'application en thème sombre
    Quand j'exporte ou j'imprime un écran
    Alors le rendu est en clair
```

### Scénarios d'erreur

```gherkin
Scénario: Contraste insuffisant
    Étant donné une palette de graphiques
    Quand je mesure le contraste de chaque série avec le fond
    Alors chaque contraste atteint au moins 3:1
```

```gherkin
Scénario: Palette par défaut de la bibliothèque
    Étant donné un graphique nouvellement ajouté
    Quand je l'affiche
    Alors il utilise la palette du projet et non celle de la bibliothèque
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Palette par thème définie dans theme.css ; option séparée pour les graphiques sombres |
| API | Aucune |
| Persistance | Option conservée avec la préférence de thème |

## Notes techniques

- FR-032 et FR-034 ne sont pas des réglages courants : à éprouver avant de trancher ADR-06.
- Une palette définie par thème, pas celle de la bibliothèque (FR-033).
- Contraste d'au moins 3:1 avec le fond (NFR-016).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-016 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-016 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Deux exigences que peu de bibliothèques permettent sans réécrire leur thème : elles conditionnent ADR-06. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-032, FR-033, FR-034}

**Tech Spec**: § 5.2 Interface, ADR-06
