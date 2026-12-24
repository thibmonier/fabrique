# US-018 — Point hebdomadaire prérempli

| | |
| --- | --- |
| Epic | EPIC-003 |
| Persona | P-001 Chef de projet |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **chef de projet**,
> je veux **ouvrir un point hebdomadaire déjà rempli des données importées et de la semaine précédente**,
> afin de **rendre un point juste en moins de dix minutes**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Que se passe-t-il si aucune semaine précédente n'existe ?
- Le point est-il modifiable après publication, et jusqu'à quand ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Point hebdomadaire
  Scénario: Préremplissage
    Étant donné un projet ayant un point la semaine précédente
    Quand j'ouvre le point de la semaine courante
    Alors les données importées de la semaine sont déjà présentes
    Et les cotations de la semaine précédente sont reprises comme point de départ
    Et la saisie restante tient en moins de dix minutes
```

### Scénarios alternatifs

```gherkin
Scénario: Premier point d'un projet
    Étant donné un projet sans point antérieur
    Quand j'ouvre son point hebdomadaire
    Alors les données importées sont présentes
    Et les cotations sont vierges sans message d'erreur
```

```gherkin
Scénario: Lecture par le directeur
    Étant donné que je suis directeur
    Quand j'ouvre le point hebdomadaire d'un projet
    Alors je le consulte sans pouvoir le modifier
```

### Scénarios d'erreur

```gherkin
Scénario: Point d'un projet qui n'est pas le mien
    Étant donné que je suis chef de projet
    Quand j'ouvre le point d'un projet dont je ne suis pas chef de projet
    Alors l'accès est refusé par un 404
```

```gherkin
Scénario: Données de la semaine manquantes
    Étant donné une semaine sans temps importés
    Quand j'ouvre le point
    Alors l'absence de données est signalée explicitement
    Et la saisie reste possible
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à point-hebdomadaire.html, utilisable au clavier |
| API | GET et PUT /api/projets/{id}/points/{semaine} |
| Persistance | Clé (projet_id, semaine) ; un point par projet et par semaine |

## Notes techniques

- Le préremplissage conditionne PT-04 : c'est l'exigence dont dépend le chrono.
- Une semaine est désignée par la date de son lundi (docs/03).
- Live Components pour la saisie sans rechargement (ADR-02).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-011 |
| Bloque | US-019, US-030 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-011 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est PT-04, l'un des deux tests dont dépend la décision de fin de prototype. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-007}

**Tech Spec**: § 4 API, § 5.2 Interface
