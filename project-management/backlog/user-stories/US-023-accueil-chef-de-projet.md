# US-023 — Accueil du chef de projet : alertes classées et expliquées

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-001 Chef de projet |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **voir en moins de deux minutes ce qui a bougé, classé par gravité, chaque alerte portant sa règle, sa valeur et son seuil**,
> afin de **savoir quoi faire plutôt que de deviner pourquoi un voyant est rouge**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Combien d'alertes affiche-t-on avant de replier ?
- Une alerte acquittée disparaît-elle, ou reste-t-elle visible ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Accueil du chef de projet
  Scénario: Lecture en moins de deux minutes
    Étant donné que je suis chef de projet avec quatre projets
    Quand j'ouvre mon accueil
    Alors les alertes sont classées de la plus grave à la moins grave
    Et chaque alerte indique sa règle, sa valeur et son seuil
    Et chaque alerte propose l'action correspondante
```

### Scénarios alternatifs

```gherkin
Scénario: Accès direct à l'action
    Étant donné une alerte de reste à faire non saisi
    Quand j'active son action
    Alors j'arrive sur la saisie du reste à faire du projet concerné
```

```gherkin
Scénario: Classement par gravité
    Étant donné des alertes rouges et oranges
    Quand j'ouvre mon accueil
    Alors les rouges précèdent les oranges
```

```gherkin
Scénario: Deux colonnes inégales
    Étant donné l'accueil, qui porte les alertes et les actions de la semaine
    Quand je l'ouvre en 1440 px de large
    Alors la région des alertes occupe environ deux tiers de la largeur
    Et la région des actions occupe environ un tiers
```

### Scénarios d'erreur

```gherkin
Scénario: Alerte sans règle lisible
    Étant donné une alerte affichée
    Quand je l'examine
    Alors elle n'affiche jamais un simple voyant sans explication
    Et sa règle est nommée
```

```gherkin
Scénario: Projets d'autres chefs de projet
    Étant donné que je suis chef de projet
    Quand j'ouvre mon accueil
    Alors aucune alerte ne concerne un projet dont je ne suis pas chef de projet
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à accueil-chef-de-projet.html, clair et sombre, utilisable au clavier |
| API | GET /api/accueil/chef-de-projet |
| Persistance | Alertes calculées à la lecture à partir des statuts (ADR-03) |

## Notes techniques

- PT-05 se chronomètre sur cet écran : deux minutes pour savoir quoi faire.
- Une alerte nomme sa règle, sa valeur et son seuil (FR-016).
- Chaque alerte porte l'action qui la résout (FR-017).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-007, US-035 |
| Bloque | US-024, US-028 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-007 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est PT-05, le second test dont dépend la décision de fin de prototype. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-015, FR-016, FR-017}

**Tech Spec**: § 5.2 Interface, § 5.1 Module Pilotage
