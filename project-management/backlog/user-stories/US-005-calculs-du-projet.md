# US-005 — Calculs d'un projet : atterrissage, dérive, avancement

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-1 |

## Card

> En tant que **chef de projet**,
> je veux **voir l'atterrissage, la dérive et l'avancement de mon projet, calculés et non saisis**,
> afin de **savoir où va mon projet sans refaire le calcul à la main**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le détail du calcul s'ouvre-t-il depuis chaque chiffre, ou seulement depuis les marges ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Calculs d'un projet
  Scénario: Atterrissage et dérive du projet P001
    Étant donné le jeu fictif chargé
    Quand je consulte le projet P001
    Alors l'atterrissage vaut 360 jours
    Et la dérive vaut +12,5 %
    Et ces valeurs sont égales à celles de data/resultats_attendus.json
```

### Scénarios alternatifs

```gherkin
Scénario: Le même chiffre à deux endroits
    Étant donné le projet P001
    Quand je compare l'atterrissage affiché sur la fiche projet et celui renvoyé par l'API
    Alors les deux valeurs sont identiques
```

```gherkin
Scénario: Consommé nul et reste à faire nul
    Étant donné un projet sans temps saisi et sans reste à faire
    Quand je consulte son avancement
    Alors l'avancement vaut 0 %
    Et aucune division par zéro ne se produit
```

### Scénarios d'erreur

```gherkin
Scénario: Jours vendus absents
    Étant donné un projet dont les jours vendus valent zéro
    Quand je consulte sa dérive
    Alors la dérive est « non calculable »
    Et le projet est orange
    Et une demande de correction est affichée
```

```gherkin
Scénario: Aucun reste à faire saisi
    Étant donné un projet sans aucune saisie de reste à faire
    Quand je consulte son atterrissage
    Alors l'atterrissage est « non calculable »
    Et le projet est orange
    Et une demande de saisie est affichée
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Les chiffres s'affichent sur la fiche projet, cas « non calculable » compris |
| API | GET /api/projets/{id} renvoie les mêmes valeurs |
| Persistance | Aucun indicateur n'est stocké : tout est calculé à la lecture (ADR-03) |

## Notes techniques

- Module Pilotage : PHP pur, sans base ni framework, exécutable en quelques millisecondes (CT-03).
- Une règle de calcul à un seul endroit : écrans, API et exports l'appellent (NFR-010).
- Tests écrits avant le code, contre data/resultats_attendus.json (NFR-012).
- Cas limites de docs/02 couverts par data/cas-limites/ (NFR-013).
- Couverture de branches à 90 % sur ce code (NFR-021).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-001, US-003 |
| Bloque | US-006, US-007, US-010 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-001, US-003 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est le premier chiffre du produit, et celui dont tous les autres dépendent. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-002}

**Tech Spec**: § 5.1 Module Pilotage, § 10 Stratégie de tests, ADR-03
