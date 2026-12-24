# US-007 — Statut d'un projet : seuils paramétrables et historisation

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-2 |

## Card

> En tant que **directeur**,
> je veux **qu'un projet passe en rouge dès qu'un seuil critique est franchi, même si son chef de projet n'a rien saisi**,
> afin de **ne pas dépendre de ce qui remonte pour voir ce qui dérive**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Qui peut modifier un seuil, et faut-il en tracer l'historique ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Statut d'un projet
  Scénario: Le pire critère détermine le statut
    Étant donné un projet dont la dérive dépasse 10 % et dont l'échéancier est à jour
    Quand le statut est recalculé
    Alors le projet est rouge
    Et le critère déclencheur est la dérive
    Et le changement est historisé avec sa valeur et son seuil
```

### Scénarios alternatifs

```gherkin
Scénario: Dérive de 10 % exactement
    Étant donné un projet dont la dérive vaut exactement 10 %
    Quand le statut est recalculé
    Alors le projet est orange
```

```gherkin
Scénario: Retour sous le seuil
    Étant donné un projet rouge dont la dérive repasse sous 5 %
    Quand le statut est recalculé
    Alors le statut est amélioré
    Et l'historique précédent est conservé
```

### Scénarios d'erreur

```gherkin
Scénario: Seuil franchi sans analyse du chef de projet
    Étant donné un projet dont un seuil critique est franchi et dont le chef de projet n'a rien saisi
    Quand le statut est recalculé
    Alors le projet est rouge
    Et la mention « Aucune analyse du chef de projet » est affichée
```

```gherkin
Scénario: Une saisie ne masque pas le rouge
    Étant donné un projet rouge par franchissement de seuil
    Quand son chef de projet cote tous les axes au vert
    Alors le projet reste rouge
    Et la cotation n'améliore pas le statut en dessous du seuil
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Santé, critère déclencheur et « depuis quand » visibles sur la fiche et la liste |
| API | Le statut et son critère figurent dans GET /api/projets et GET /api/projets/{id} |
| Persistance | `statut_calcule` historisé à chaque changement ; `seuil` est une table, pas une constante |

## Notes techniques

- Le statut est le plus grave des critères de docs/02, recalculé à chaque import et à chaque saisie.
- Le point hebdomadaire manquant produit une relance mais ne change pas la santé (docs/02).
- Les seuils sont des paramètres, pas des constantes dans le code (NFR-011).
- Reproduire à l'identique data/cas-limites/attendus.csv.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-005 |
| Bloque | US-009, US-023, US-025 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-005 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est la garantie qu'une dérive ne reste pas invisible jusqu'au comité suivant. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-020}

**Tech Spec**: § 3 Modèle de données, § 5.1 Module Pilotage
