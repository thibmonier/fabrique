# US-002 — Veille des versions et des avis de sécurité

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-2 |

## Card

> En tant que **administrateur**,
> je veux **qu'un contrôle régulier regroupe en une seule issue les versions en retard et les avis de sécurité, avec leur compatibilité et leur criticité**,
> afin de **maintenir la pile à jour sans effort et lancer la mise à jour dans la foulée**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- À quelle fréquence ? Hebdomadaire ou mensuelle ?
- Une issue ou une pull request : laquelle convient mieux au rythme du dépôt ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Veille des versions
  Scénario: Un passage régulier produit une seule issue
    Étant donné un dépôt dont plusieurs dépendances ont une version plus récente
    Quand le contrôle régulier s'exécute
    Alors une seule issue est ouverte
    Et elle liste chaque dépendance avec sa version actuelle, la version disponible, sa compatibilité avec PHP 8.6 et sa criticité
```

### Scénarios alternatifs

```gherkin
Scénario: Rien à signaler
    Étant donné un dépôt dont toutes les dépendances sont à jour et sans avis de sécurité
    Quand le contrôle régulier s'exécute
    Alors aucune issue n'est ouverte
    Et le journal de l'exécution indique que rien n'est à signaler
```

```gherkin
Scénario: Une issue est déjà ouverte
    Étant donné une issue de veille déjà ouverte
    Quand le contrôle régulier s'exécute à nouveau
    Alors l'issue existante est mise à jour
    Et aucune seconde issue n'est créée
```

### Scénarios d'erreur

```gherkin
Scénario: Avis de sécurité critique
    Étant donné une dépendance visée par un avis de sécurité critique
    Quand le contrôle régulier s'exécute
    Alors l'issue le place en tête de liste
    Et sa criticité est indiquée explicitement
```

```gherkin
Scénario: Montée majeure incompatible avec PHP 8.6
    Étant donné une dépendance dont la version majeure disponible n'annonce pas PHP 8.6
    Quand le contrôle régulier s'exécute
    Alors l'issue la signale comme incompatible
    Et elle n'est pas proposée à la mise à jour immédiate
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Aucune : le résultat est une issue ou une pull request |
| API | Aucune |
| Persistance | Aucune |

## Notes techniques

- Aucun outil externe (ADR-08) : `composer audit`, `composer outdated --direct`, `npm audit` si une dépendance front existe, et comparaison de l'étiquette de l'image Docker.
- Regrouper les mises à jour correctives ; sortir les montées majeures séparément.
- Ne remplace pas l'analyse des dépendances à chaque livraison (NFR-009) : l'une bloque, l'autre entretient.
- Renovate reste candidat pour l'architecture définitive, pas pour le prototype.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-001 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-001 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Les versions de la pile sont datées de décembre 2026 : sans contrôle régulier, elles vieillissent en silence. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {NFR-026}

**Tech Spec**: § 11.3 Maintenance des versions, ADR-08
