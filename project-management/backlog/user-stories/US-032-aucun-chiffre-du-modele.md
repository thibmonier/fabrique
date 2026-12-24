# US-032 — Aucun chiffre ne vient du modèle

| | |
| --- | --- |
| Epic | EPIC-005 |
| Persona | P-002 Directeur |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-7 |

## Card

> En tant que **directeur**,
> je veux **être certain qu'aucun chiffre affiché ne provient d'un modèle d'IA**,
> afin de **pouvoir engager une décision sur ces chiffres**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Comment vérifie-t-on cette garantie autrement que par relecture du code ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Origine des chiffres
  Scénario: Les chiffres viennent du calcul
    Étant donné une synthèse rédigée par le modèle
    Quand je compare les chiffres qu'elle cite à ceux de la fiche projet
    Alors ils sont identiques
    Et ils proviennent du module de calcul
```

### Scénarios alternatifs

```gherkin
Scénario: Chiffres injectés et non générés
    Étant donné la demande envoyée au modèle
    Quand je l'examine
    Alors les chiffres y sont fournis en entrée
    Et il ne lui est pas demandé d'en calculer
```

```gherkin
Scénario: Synthèse sans chiffre
    Étant donné un point hebdomadaire sans indicateur calculable
    Quand une synthèse est demandée
    Alors elle ne cite aucun chiffre
```

### Scénarios d'erreur

```gherkin
Scénario: Le modèle produit un chiffre inattendu
    Étant donné une réponse du modèle contenant un chiffre absent des données fournies
    Quand la proposition est présentée
    Alors l'écart est signalé au relecteur
```

```gherkin
Scénario: Chiffre d'une synthèse repris dans un indicateur
    Étant donné le code du projet
    Quand je cherche les sources des indicateurs affichés
    Alors aucune ne provient du module Assistance
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Les chiffres affichés proviennent toujours du module de calcul |
| API | Les réponses d'indicateurs ne traversent jamais le module Assistance |
| Persistance | Aucune valeur produite par un modèle n'est stockée comme indicateur |

## Notes techniques

- Règle non négociable 6 du projet : l'application calcule, l'IA rédige (FR-036).
- Vérifiable par le contrôle de dépendances entre modules : Pilotage ne dépend pas d'Assistance.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-029 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-029 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Règle non négociable du projet : l'application calcule, l'IA rédige. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-036}

**Tech Spec**: § 5.1 Modules, § 10 Stratégie de tests
