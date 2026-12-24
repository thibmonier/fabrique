# US-025 — Accueil du directeur : décisions à prendre

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-002 Directeur |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-5 |

## Card

> En tant que **directeur**,
> je veux **voir les décisions qui m'attendent : arbitrages, projets critiques et analyses manquantes**,
> afin de **arbitrer sur ce qui compte sans parcourir douze projets**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Dans quel ordre : par gravité, par échéance, ou par montant en jeu ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Accueil du directeur
  Scénario: Les trois familles de décisions
    Étant donné le jeu fictif chargé
    Quand j'ouvre mon accueil de directeur
    Alors les arbitrages demandés sont listés
    Et les projets critiques sans analyse sont listés
    Et les projets dont le chef de projet n'a rien saisi sont listés
```

### Scénarios alternatifs

```gherkin
Scénario: Accès direct depuis une décision
    Étant donné un arbitrage demandé
    Quand je l'ouvre depuis l'accueil
    Alors j'arrive sur la demande avec sa cause, ses options et son échéance
```

```gherkin
Scénario: Chiffres clés visibles
    Étant donné mon accueil
    Quand je le consulte
    Alors les chiffres clés de l'entité sont présents sur le même écran
```

### Scénarios d'erreur

```gherkin
Scénario: Un chef de projet ouvre cet accueil
    Étant donné que je suis chef de projet
    Quand je demande l'accueil du directeur
    Alors l'accès est refusé
    Et je suis renvoyé vers mon propre accueil
```

```gherkin
Scénario: Projet critique sans analyse
    Étant donné un projet rouge dont le chef de projet n'a rien saisi
    Quand j'ouvre mon accueil
    Alors il apparaît comme analyse manquante
    Et il n'est pas confondu avec un projet analysé
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à accueil-directeur.html ; bloc de décision de docs/04 |
| API | GET /api/accueil/directeur |
| Persistance | Aucune : agrégats calculés à la lecture |

## Notes techniques

- Trois familles de décisions (FR-019) : arbitrages, projets critiques sans analyse, saisies manquantes.
- Réservé au rôle directeur (NFR-004).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-007, US-022 |
| Bloque | US-027, US-028 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-007, US-022 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Transforme un tour de table hebdomadaire en une liste de décisions datées. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-019}

**Tech Spec**: § 5.2 Interface, § 7 Sécurité
