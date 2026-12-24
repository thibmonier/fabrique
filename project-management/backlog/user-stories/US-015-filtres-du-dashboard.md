# US-015 — Filtres du dashboard appliqués aux totaux, graphiques et liste

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-002 Directeur |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-5 |

## Card

> En tant que **directeur**,
> je veux **filtrer le dashboard par santé, type, chef de projet et site, et que tout suive le filtre**,
> afin de **isoler un sous-ensemble sans quitter l'écran ni douter des totaux**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Les filtres se cumulent-ils librement, ou certains s'excluent-ils ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Filtres du dashboard
  Scénario: Un filtre s'applique à tout l'écran
    Étant donné le dashboard Projets
    Quand je filtre sur la santé « rouge »
    Alors la liste ne contient que les projets rouges
    Et les totaux ne portent que sur eux
    Et les graphiques sont recalculés sur le même périmètre
```

### Scénarios alternatifs

```gherkin
Scénario: Cumul de filtres
    Étant donné le dashboard filtré sur la santé « rouge »
    Quand j'ajoute un filtre sur le site A
    Alors les deux filtres se cumulent sur la liste, les totaux et les graphiques
```

```gherkin
Scénario: Réinitialisation
    Étant donné un dashboard filtré
    Quand je réinitialise les filtres
    Alors l'écran revient au portefeuille complet autorisé par mes droits
```

### Scénarios d'erreur

```gherkin
Scénario: Filtre sans résultat
    Étant donné le dashboard
    Quand je combine des filtres ne laissant aucun projet
    Alors un état vide explicite est affiché
    Et les totaux affichent zéro plutôt que des valeurs résiduelles
```

```gherkin
Scénario: Filtre laissant une seule personne dans un total de coût
    Étant donné un filtre ne laissant qu'une personne
    Quand je consulte le total de coût
    Alors il est masqué
    Et le motif du masquage est indiqué
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Filtres accessibles au clavier, mise à jour sans rechargement complet |
| API | GET /api/dashboards/projets?sante=&type=&chef_de_projet=&site= |
| Persistance | Index servant le filtrage ; mesure de performance sous filtre |

## Notes techniques

- Totaux, graphiques et liste suivent le filtre (FR-013).
- Le masquage des totaux déductibles s'applique après filtrage (NFR-006).
- Point de mesure d'ADR-03 : c'est l'écran le plus coûteux du prototype.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-014 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-014 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Un filtre qui ne s'applique qu'à la liste produit des totaux faux : c'est pire que pas de filtre. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-013}

**Tech Spec**: § 4 API, § 7 Sécurité, § 8 Performance
