# US-030 — Synthèse proposée, validée par le chef de projet

| | |
| --- | --- |
| Epic | EPIC-005 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-6 |

## Card

> En tant que **chef de projet**,
> je veux **recevoir une proposition de synthèse que je relis et valide avant qu'elle ne soit publiée**,
> afin de **gagner du temps de rédaction sans endosser un texte que je n'ai pas lu**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Une synthèse modifiée garde-t-elle la trace de la proposition d'origine ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Synthèse assistée
  Scénario: Proposition puis validation
    Étant donné un point hebdomadaire rempli
    Quand je demande une synthèse
    Alors une proposition m'est présentée comme proposition
    Et elle n'est publiée qu'après ma validation
```

### Scénarios alternatifs

```gherkin
Scénario: Modification avant validation
    Étant donné une proposition de synthèse
    Quand je la modifie puis la valide
    Alors le texte publié est le mien
```

```gherkin
Scénario: Refus de la proposition
    Étant donné une proposition de synthèse
    Quand je la refuse
    Alors rien n'est publié
    Et le point hebdomadaire reste inchangé
```

### Scénarios d'erreur

```gherkin
Scénario: Le modèle est indisponible
    Étant donné un fournisseur de modèle injoignable
    Quand je demande une synthèse
    Alors l'indisponibilité est signalée en français
    Et la saisie manuelle reste possible
```

```gherkin
Scénario: Publication sans validation
    Étant donné une proposition de synthèse non validée
    Quand je consulte le point publié
    Alors la proposition n'y figure pas
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Proposition clairement présentée comme telle, modifiable, conforme à docs/04 |
| API | POST /api/projets/{id}/points/{semaine}/synthese |
| Persistance | La synthèse publiée est rattachée au point hebdomadaire |

## Notes techniques

- Toute production du modèle est une proposition (FR-037).
- La synthèse s'appuie sur les chiffres calculés et les notes, pas sur une invention (FR-035).
- Le fournisseur indisponible est un cas nominal : l'application reste utilisable (NFR-018).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-018, US-029 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-018, US-029 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | L'IA rédige, l'humain engage : c'est la règle qui rend l'assistance acceptable. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-035, FR-037}

**Tech Spec**: § 5.1 Module Assistance, § 9 Gestion des erreurs
