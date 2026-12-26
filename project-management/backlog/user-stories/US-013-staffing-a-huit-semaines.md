# US-013 — Staffing prévu à 8 semaines, ferme et provisoire

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **voir le staffing prévu de mon projet sur 8 semaines, en distinguant le ferme du provisoire**,
> afin de **repérer un besoin non couvert avant qu'il ne devienne un retard**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le besoin non couvert se montre-t-il par profil, ou agrégé ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Staffing du projet
  Scénario: Huit semaines de staffing
    Étant donné le projet P001 et le jeu fictif
    Quand j'ouvre son staffing
    Alors huit semaines sont affichées à partir du 18 janvier 2027
    Et les affectations fermes et provisoires sont distinguées
    Et le besoin non couvert est visible
```

### Scénarios alternatifs

```gherkin
Scénario: Besoin entièrement couvert
    Étant donné une semaine dont le besoin est couvert
    Quand je la consulte
    Alors aucun besoin non couvert n'est signalé
```

```gherkin
Scénario: Chef de projet limité à ses équipes
    Étant donné que je suis chef de projet
    Quand j'ouvre le staffing
    Alors je ne vois que les équipes de mes projets
```

### Scénarios d'erreur

```gherkin
Scénario: Aucun motif d'absence
    Étant donné une semaine comportant des absences
    Quand je consulte le staffing
    Alors les jours d'absence apparaissent
    Et aucun motif d'absence n'est affiché
```

```gherkin
Scénario: Aucune affectation
    Étant donné un projet sans affectation sur les huit semaines
    Quand j'ouvre son staffing
    Alors un état vide explicite est affiché
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Vue hebdomadaire, ferme et provisoire distingués visuellement. En-têtes de semaine au format **« S3 », sans zéro de remplissage**, comme `dashboard-staffing.html`. Référence du contenu : la carte de staffing de `fiche-projet.html`, **validée le 24/12/2026** ; `staffing-projet.html` et `-sombre` ne servent que l'intégration |
| API | GET /api/projets/{id}/staffing |
| Persistance | Index sur (semaine_du, statut) de la table affectation |

## Notes techniques

- Besoin non couvert : Σ par projet, semaine et profil de (besoin − affecté), si positif (docs/02).
- Aucun motif d'absence n'est stocké ni affiché (NFR-007).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-003 |
| Bloque | US-026 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-003 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Prépare aussi le lot 2 de docs/06, qui exige la distinction ferme / provisoire / pondérée. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-006}

**Tech Spec**: § 3 Modèle de données, § 7 Sécurité
