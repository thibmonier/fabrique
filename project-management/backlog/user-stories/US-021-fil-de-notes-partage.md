# US-021 — Fil de notes partagé

| | |
| --- | --- |
| Epic | EPIC-003 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **tenir un fil de notes daté, attribué, classé par type et recherchable**,
> afin de **garder la mémoire d'un projet sans la disperser dans des courriels**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Quels types de notes ? La liste est-elle fermée ou extensible ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Notes
  Scénario: Ajout d'une note
    Étant donné la fiche d'un projet
    Quand j'ajoute une note de type « décision »
    Alors elle est enregistrée avec sa date et mon nom
    Et elle apparaît en tête du fil
```

### Scénarios alternatifs

```gherkin
Scénario: Recherche dans le fil
    Étant donné un projet comportant plusieurs notes
    Quand je recherche un mot présent dans l'une d'elles
    Alors seules les notes correspondantes sont affichées
```

```gherkin
Scénario: Le directeur écrit aussi
    Étant donné que je suis directeur
    Quand j'ajoute une note sur un projet
    Alors elle est enregistrée et attribuée à mon compte
```

### Scénarios d'erreur

```gherkin
Scénario: Note vide
    Étant donné le formulaire de note
    Quand je l'enregistre sans contenu
    Alors la saisie est refusée avec un message en français
```

```gherkin
Scénario: Fil vide
    Étant donné un projet sans note
    Quand j'ouvre son fil
    Alors un état vide explicite est affiché
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Fil chronologique, filtre par type, champ de recherche |
| API | GET et POST /api/projets/{id}/notes |
| Persistance | Aucune clé d'unicité : import initial seulement (docs/03) |

## Notes techniques

- Note datée, attribuée, classée par type, recherchable (FR-010).
- Attention : le texte libre des notes part vers l'IA, donc il passe par l'anonymisation (FR-038, R-05).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-010 |
| Bloque | US-029 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-010 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | La mémoire du projet, et une source de contexte pour la synthèse rédigée par l'IA. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-010}

**Tech Spec**: § 4 API, § 7 Sécurité
