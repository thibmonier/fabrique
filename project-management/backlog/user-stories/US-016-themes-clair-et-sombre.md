# US-016 — Thème clair par défaut et choix conservé

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **utilisateur**,
> je veux **ouvrir l'application en thème clair et pouvoir choisir le thème sombre**,
> afin de **travailler dans le thème qui me convient sans le réimposer à chaque session**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le choix est-il par compte ou par navigateur ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Choix du thème
  Scénario: Thème clair par défaut
    Étant donné un navigateur réglé en thème sombre au niveau du système
    Quand j'ouvre l'application pour la première fois
    Alors l'application s'affiche en thème clair
```

### Scénarios alternatifs

```gherkin
Scénario: Passage au thème sombre
    Étant donné l'application en thème clair
    Quand je choisis le thème sombre
    Alors l'interface passe en sombre
    Et le rendu est conforme aux maquettes sombres
```

```gherkin
Scénario: Choix conservé
    Étant donné que j'ai choisi le thème sombre
    Quand j'ouvre une nouvelle session
    Alors l'application s'affiche en thème sombre
```

### Scénarios d'erreur

```gherkin
Scénario: Préférence illisible
    Étant donné une préférence de thème corrompue
    Quand j'ouvre l'application
    Alors elle s'affiche en thème clair
    Et aucune erreur n'est présentée à l'utilisateur
```

```gherkin
Scénario: Les graphiques ne suivent pas le thème sombre
    Étant donné l'application en thème sombre
    Quand j'affiche un écran comportant un graphique
    Alors le graphique garde son fond clair
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Choix segmenté, conforme à docs/04 ; theme.css reste le seul fichier d'identité |
| API | La préférence est portée par le profil utilisateur |
| Persistance | Préférence conservée entre les sessions |

## Notes techniques

- Le réglage du système ne force pas le sombre (FR-030).
- design/theme.css : « changer d'identité visuelle = modifier ce seul fichier ».

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-008 |
| Bloque | US-017 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-008 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Exigence explicite du design system, et condition de conformité des écrans aux maquettes. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-030, FR-031}

**Tech Spec**: § 5.2 Interface
