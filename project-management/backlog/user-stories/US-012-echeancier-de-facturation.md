# US-012 — Échéancier de facturation et alerte de retard

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-002 Directeur |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **directeur**,
> je veux **suivre les échéances à facturer, facturées et encaissées, et être alerté des retards**,
> afin de **ne pas laisser une échéance dépassée passer inaperçue**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le seuil de retard de 5 et 15 jours est-il réglable comme les autres seuils ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Échéancier
  Scénario: États de l'échéancier
    Étant donné un projet avec plusieurs échéances
    Quand j'ouvre son échéancier
    Alors chaque échéance apparaît comme à facturer, facturée ou encaissée
    Et le reste à facturer sur le produit est affiché
```

### Scénarios alternatifs

```gherkin
Scénario: Facturé d'avance
    Étant donné un projet dont le facturé dépasse le CA produit
    Quand j'ouvre son échéancier
    Alors le montant facturé d'avance est affiché
```

```gherkin
Scénario: Retard modéré
    Étant donné une échéance non facturée depuis 7 jours
    Quand le statut est recalculé
    Alors le projet passe à l'orange sur le critère d'échéance
```

### Scénarios d'erreur

```gherkin
Scénario: Retard critique
    Étant donné une échéance non facturée depuis 20 jours
    Quand le statut est recalculé
    Alors le projet passe au rouge
    Et une alerte est émise avec sa règle, sa valeur et son seuil
```

```gherkin
Scénario: Aucune échéance
    Étant donné un projet sans échéance
    Quand j'ouvre son échéancier
    Alors un état vide explicite est affiché
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Tableau des échéances et **quatre grandeurs : montant du contrat, CA produit avec son avancement, facturé, reste à facturer**. Alerte liée à l'action : l'échéance nommée, sa valeur, son seuil et le lien vers l'échéancier, sur le motif de `accueil-chef-de-projet.html`. Référence du contenu : la carte « Échéancier » de `fiche-projet.html` et le montant du contrat (« 60 % du contrat de 204 800 € »), **validées le 24/12/2026** ; `echeancier-projet.html` et `-sombre` ne servent que l'intégration |
| API | GET /api/projets/{id}/echeances |
| Persistance | Clé (projet_id, libelle, date_prevue), index sur (projet_id, date_prevue) |

## Notes techniques

- Formules docs/02 : facturé, reste à facturer sur le produit, facturé d'avance.
- Seuils d'échéance non facturée : 5 jours orange, 15 jours rouge (docs/02).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-007 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-007 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Une échéance oubliée est un encaissement différé, directement mesurable. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-005}

**Tech Spec**: § 3 Modèle de données, § 4 API
