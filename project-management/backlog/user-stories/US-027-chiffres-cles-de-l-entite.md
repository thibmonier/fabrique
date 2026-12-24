# US-027 — Chiffres clés de l'entité

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-002 Directeur |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-6 |

## Card

> En tant que **directeur**,
> je veux **voir le CA produit, la marge, le taux d'activité et le reste à facturer de l'entité**,
> afin de **situer l'entité d'un coup d'œil, sans exporter dans un tableur**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Faut-il un comparatif avec la période précédente ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Chiffres clés
  Scénario: Les quatre chiffres de l'entité
    Étant donné le jeu fictif chargé
    Quand j'ouvre les chiffres clés
    Alors le CA produit vaut 1 218 000 €
    Et la marge totale vaut 31,2 %
    Et le taux d'activité et le reste à facturer sont affichés
```

### Scénarios alternatifs

```gherkin
Scénario: Marge totale et non moyenne
    Étant donné des projets de tailles différentes
    Quand je consulte la marge totale
    Alors elle est calculée sur les totaux et non comme la moyenne des marges
```

```gherkin
Scénario: Cohérence avec le dashboard
    Étant donné les chiffres clés et le dashboard Projets
    Quand je compare la marge affichée aux deux endroits
    Alors les deux valeurs sont identiques
```

### Scénarios d'erreur

```gherkin
Scénario: Un chef de projet demande les chiffres de l'entité
    Étant donné que je suis chef de projet
    Quand je demande les chiffres clés de l'entité
    Alors l'accès est refusé
```

```gherkin
Scénario: Total déductible après filtrage
    Étant donné un filtre ne laissant qu'une personne dans le total de coût
    Quand je consulte les chiffres clés
    Alors ce total est masqué avec son motif
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Cartes d'indicateur conformes à docs/04 |
| API | GET /api/dashboards/entite |
| Persistance | Aucune |

## Notes techniques

- Marge totale de l'entité : jamais la moyenne des marges (docs/02).
- Les mêmes règles que les dashboards, appelées au même endroit (NFR-010).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-008, US-025 |
| Bloque | US-028 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-008, US-025 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Le chiffre que le directeur cherche en premier, aujourd'hui recomposé à la main. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-022}

**Tech Spec**: § 5.1 Module Pilotage, § 7 Sécurité
