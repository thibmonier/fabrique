# US-022 — Demande d'arbitrage et réponse

| | |
| --- | --- |
| Epic | EPIC-003 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **demander un arbitrage avec sa cause, ses options et son échéance, et suivre la réponse**,
> afin de **obtenir une décision sans relancer par courriel**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Une demande sans réponse à l'échéance doit-elle produire une alerte ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Arbitrage
  Scénario: Demande complète
    Étant donné un projet bloqué
    Quand je demande un arbitrage avec sa cause, deux options et une échéance
    Alors la demande est enregistrée et ouverte
    Et elle reste ouverte jusqu'à la réponse
```

### Scénarios alternatifs

```gherkin
Scénario: Réponse du directeur
    Étant donné une demande ouverte
    Quand le directeur y répond
    Alors la demande est close
    Et la réponse est visible par le chef de projet
```

```gherkin
Scénario: Demande visible sur l'accueil du directeur
    Étant donné une demande ouverte sur un projet critique
    Quand le directeur ouvre son accueil
    Alors la demande apparaît avec sa cause, ses options et son échéance
```

### Scénarios d'erreur

```gherkin
Scénario: Demande sans option
    Étant donné le formulaire de demande
    Quand je l'enregistre sans option
    Alors la saisie est refusée
    Et le motif indique qu'au moins une option est requise
```

```gherkin
Scénario: Un chef de projet tente de répondre
    Étant donné une demande ouverte
    Quand un chef de projet tente d'y répondre
    Alors l'opération est refusée
    Et le droit de réponse reste réservé au directeur
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Bloc de décision conforme à docs/04 ; cause, options et échéance obligatoires |
| API | POST /api/projets/{id}/arbitrages et POST /api/arbitrages/{id}/reponse |
| Persistance | Clé (projet_id, demande_le, type) ; réponse rattachée à la demande |

## Notes techniques

- Cause, options et échéance obligatoires (FR-011).
- Le droit de demande appartient au chef de projet, le droit de réponse au directeur (docs/01).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-010 |
| Bloque | US-025 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-010 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Répond à une frustration énoncée : alerter sans savoir ce que l'alerte produit. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-011}

**Tech Spec**: § 4 API, § 7 Sécurité
