# US-024 — Page utile sans alerte

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-001 Chef de projet |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-5 |

## Card

> En tant que **chef de projet**,
> je veux **que mon accueil reste utile quand aucun projet ne dérive**,
> afin de **ne pas avoir l'impression que l'application est vide ou en panne**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Que met-on en avant : les jalons à venir, les échéances, ou les deux ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Accueil sans alerte
  Scénario: Aucun projet ne dérive
    Étant donné un portefeuille sans aucune alerte
    Quand j'ouvre mon accueil
    Alors les prochains jalons sont affichés
    Et les échéances à venir sont affichées
    Et aucun espace vide n'est présenté
```

### Scénarios alternatifs

```gherkin
Scénario: Alertes résolues en cours de journée
    Étant donné un accueil qui comportait des alertes
    Quand la dernière alerte est résolue
    Alors l'écran bascule sur le contenu utile sans rechargement complet
```

```gherkin
Scénario: Accueil du directeur sans décision
    Étant donné qu'aucune décision n'est à prendre
    Quand le directeur ouvre son accueil
    Alors les chiffres clés de l'entité restent affichés
```

### Scénarios d'erreur

```gherkin
Scénario: Aucun jalon ni échéance à venir
    Étant donné un portefeuille sans jalon ni échéance dans les prochaines semaines
    Quand j'ouvre mon accueil
    Alors un état vide explicite est affiché
    Et il indique pourquoi la page est vide
```

```gherkin
Scénario: Aucun projet du tout
    Étant donné un chef de projet sans projet
    Quand j'ouvre mon accueil
    Alors un état vide explicite est affiché
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Contenu de repli conforme à `design/maquettes/accueil-chef-de-projet.html` (clair) et `accueil-chef-de-projet-sombre.html`, jamais un cadre vide |
| API | La même réponse porte jalons et échéances |
| Persistance | Aucune |

## Notes techniques

- Sans alerte, la page reste utile (FR-018).
- Cas vides traités partout (NFR-018).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-023 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-023 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Un écran vide fait douter de l'outil ; c'est un cas nominal, pas un cas limite. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-018}

**Tech Spec**: § 5.2 Interface, § 9 Gestion des erreurs
