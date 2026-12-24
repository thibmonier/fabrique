# US-014 — Dashboard Projets : projets qui dérivent et leur coût

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-002 Directeur |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **directeur**,
> je veux **voir d'un coup les projets qui dérivent et ce que cela coûte**,
> afin de **arbitrer sur le portefeuille plutôt que projet par projet**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Les graphiques du dashboard reprennent-ils tous ceux de la maquette, ou un sous-ensemble ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Dashboard Projets
  Scénario: Vue du portefeuille
    Étant donné le jeu fictif chargé
    Quand j'ouvre le dashboard Projets
    Alors la répartition par santé affiche 3 rouges, 3 oranges et 6 verts
    Et la dérive par projet est présentée
    Et la marge perdue sur les projets rouges vaut 44 280 €
```

### Scénarios alternatifs

```gherkin
Scénario: Tableau de données accessible depuis un graphique
    Étant donné un graphique du dashboard
    Quand j'accède à son tableau de données
    Alors les mêmes valeurs y figurent sous forme de tableau
```

```gherkin
Scénario: Valeur exacte au clavier
    Étant donné un graphique du dashboard
    Quand je le parcours au clavier
    Alors la valeur exacte de chaque point est accessible
```

### Scénarios d'erreur

```gherkin
Scénario: Chef de projet sur le dashboard
    Étant donné que je suis chef de projet
    Quand j'ouvre le dashboard Projets
    Alors les totaux ne portent que sur mes projets
    Et le coût journalier par profil n'apparaît pas
```

```gherkin
Scénario: Portefeuille vide
    Étant donné un portefeuille sans projet actif
    Quand j'ouvre le dashboard
    Alors un état vide explicite est affiché
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à dashboard-projets.html, clair et sombre ; graphiques en clair forcé |
| API | GET /api/dashboards/projets |
| Persistance | Aucun agrégat stocké (ADR-03) |

## Notes techniques

- Mêmes calculs que l'accueil (FR-014) : une règle à un seul endroit (NFR-010).
- Marge totale : jamais la moyenne des marges (docs/02).
- Chaque graphique expose un tableau de données et la valeur exacte au clavier (docs/04).
- Bibliothèque de graphiques : voir ADR-06.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-006, US-009 |
| Bloque | US-015, US-028 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-006, US-009 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Transforme douze fiches en une décision de portefeuille. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-012}

**Tech Spec**: § 5.1 Module Pilotage, § 5.2 Interface, ADR-06
