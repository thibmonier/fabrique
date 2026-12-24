# US-020 — Confiance dans le prochain jalon

| | |
| --- | --- |
| Epic | EPIC-003 |
| Persona | P-001 Chef de projet |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **chef de projet**,
> je veux **indiquer ma confiance dans le prochain jalon de 1 à 5 et voir l'écart avec la semaine précédente**,
> afin de **signaler une inquiétude avant qu'elle ne devienne un retard constaté**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Une baisse de confiance doit-elle déclencher une alerte, ou rester informative ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Confiance dans le jalon
  Scénario: Saisie de la confiance
    Étant donné le point hebdomadaire d'un projet
    Quand j'indique une confiance de 2 sur 5
    Alors la valeur est enregistrée
    Et l'écart avec la semaine précédente est affiché
```

### Scénarios alternatifs

```gherkin
Scénario: Première semaine
    Étant donné un projet sans point antérieur
    Quand j'indique ma confiance
    Alors aucun écart n'est affiché
    Et aucune erreur n'est présentée
```

```gherkin
Scénario: Confiance stable
    Étant donné une confiance identique à la semaine précédente
    Quand j'enregistre le point
    Alors l'écart affiché vaut zéro
```

### Scénarios d'erreur

```gherkin
Scénario: Valeur hors bornes
    Étant donné le point hebdomadaire
    Quand j'indique une confiance de 7
    Alors la saisie est refusée avec un message en français
```

```gherkin
Scénario: Valeur absente
    Étant donné le point hebdomadaire
    Quand je publie sans indiquer de confiance
    Alors l'absence est signalée
    Et le point n'est pas publié
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Choix de 1 à 5, écart affiché à côté |
| API | Champ `confiance_prochain_jalon` du point hebdomadaire |
| Persistance | Valeur rattachée au point de la semaine |

## Notes techniques

- L'écart avec la semaine précédente est affiché (FR-009).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-018 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-018 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Un indicateur avancé : il bouge avant les chiffres. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-009}

**Tech Spec**: § 4 API
