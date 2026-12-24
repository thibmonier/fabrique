# US-019 — Cotation des quatre axes avec tendance

| | |
| --- | --- |
| Epic | EPIC-003 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **chef de projet**,
> je veux **coter délais, périmètre et qualité, budget et relation client, avec une tendance**,
> afin de **donner une lecture qualitative que les chiffres seuls ne portent pas**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- La justification est-elle obligatoire sur chaque axe, ou seulement en cas d'écart ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Cotation
  Scénario: Cotation des quatre axes
    Étant donné le point hebdomadaire d'un projet
    Quand je cote les quatre axes avec leur tendance
    Alors le statut global est au moins aussi grave que le pire axe
    Et la cotation est enregistrée pour la semaine
```

### Scénarios alternatifs

```gherkin
Scénario: Statut global meilleur que le pire axe, avec justification
    Étant donné un axe coté rouge
    Quand je déclare un statut global orange avec une justification
    Alors le statut global est accepté
    Et la justification est conservée
```

```gherkin
Scénario: Tendance par rapport à la semaine précédente
    Étant donné un axe coté orange la semaine précédente et rouge cette semaine
    Quand j'enregistre la cotation
    Alors la tendance « dégradation » est affichée
```

### Scénarios d'erreur

```gherkin
Scénario: Statut global meilleur sans justification
    Étant donné un axe coté rouge
    Quand je déclare un statut global orange sans justification
    Alors la saisie est refusée
    Et le motif indique qu'une justification est requise
```

```gherkin
Scénario: Seuil critique franchi malgré une cotation favorable
    Étant donné un projet dont la dérive dépasse 10 %
    Quand je cote tous les axes au vert avec justification
    Alors le projet reste rouge
    Et la mention du critère déclencheur est affichée
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Choix segmenté par axe, tendance visible, conforme à docs/04 |
| API | PUT /api/projets/{id}/points/{semaine} |
| Persistance | Cotations rattachées au point hebdomadaire |

## Notes techniques

- Le statut global ne dépasse pas le pire axe sans justification (FR-008).
- Un seuil critique franchi impose le rouge, même justifié (FR-008, FR-020).
- La saisie peut aggraver un statut, jamais l'améliorer sous le seuil (docs/02).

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
| Valuable | Complète les seuils automatiques par le jugement du chef de projet, sans pouvoir les contredire. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-008}

**Tech Spec**: § 4 API, § 5.1 Module Pilotage
