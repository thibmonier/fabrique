# US-011 — Saisie du reste à faire par lot, historisée

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **chef de projet**,
> je veux **saisir le reste à faire lot par lot et voir aussitôt l'effet sur l'atterrissage et la marge**,
> afin de **estimer en connaissance de cause plutôt qu'à l'aveugle**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Faut-il un garde-fou quand une saisie fait basculer le projet en rouge ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Saisie du reste à faire
  Scénario: Saisie sur un lot
    Étant donné la fiche du projet P001
    Quand je saisis 42,5 jours de reste à faire sur le lot L2
    Alors la saisie est enregistrée avec mon nom et la date
    Et l'atterrissage et la marge à terminaison sont recalculés
    Et le statut du projet est recalculé
```

### Scénarios alternatifs

```gherkin
Scénario: Historique conservé
    Étant donné plusieurs saisies successives sur un même lot
    Quand je consulte l'historique du lot
    Alors chaque valeur apparaît avec son auteur et sa date
```

```gherkin
Scénario: Ajustement par le directeur
    Étant donné que je suis directeur
    Quand j'ajuste le reste à faire d'un projet
    Alors l'ajustement est enregistré et tracé comme venant de moi
```

### Scénarios d'erreur

```gherkin
Scénario: Valeur négative
    Étant donné la saisie du reste à faire
    Quand je saisis une valeur négative
    Alors la saisie est refusée avec un message en français
    Et la valeur précédente est conservée
```

```gherkin
Scénario: Saisie concurrente
    Étant donné deux saisies simultanées sur le même lot et la même date
    Quand la seconde est enregistrée
    Alors un conflit est signalé
    Et aucune valeur n'est écrasée en silence
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | **Un champ nombre par lot d'une liste fermée** — jamais un lot saisi en texte libre, qu'une faute de frappe créerait — **prérempli avec la dernière saisie, chaque champ rappelant sa valeur précédente**, et un **total** qui dit l'atterrissage et la dérive qui en découlent. Recalcul visible sans rechargement. Référence : le bloc « 1. Reste à faire » de `point-hebdomadaire.html`, **validée le 24/12/2026, qui fait autorité** ; `saisie-reste-a-faire.html` et `-sombre` ne servent que l'intégration |
| API | PUT /api/projets/{id}/lots/{lot}/reste-a-faire |
| Persistance | Clé (projet_id, lot, date_saisie) ; auteur conservé |

## Notes techniques

- Chaque valeur est historisée avec auteur et date (FR-003).
- Le recalcul du statut est synchrone à la saisie (FR-020, tech-spec § 6.1).
- Live Components pour le recalcul sans rechargement (ADR-02).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-010 |
| Bloque | US-018 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-010 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Répond directement à une frustration énoncée : saisir sans voir l'effet. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-003}

**Tech Spec**: § 4 API, § 6.1 Traitements asynchrones
