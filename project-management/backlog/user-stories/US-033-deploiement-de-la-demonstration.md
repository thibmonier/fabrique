# US-033 — Déploiement de la démonstration

| | |
| --- | --- |
| Epic | EPIC-005 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-7 |

## Card

> En tant que **administrateur**,
> je veux **déployer une démonstration accessible, chargée de données fictives**,
> afin de **que les utilisateurs puissent éprouver PT-04 et PT-05 sur un vrai environnement**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Qui a accès à la démonstration, et pour combien de temps ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Démonstration déployée
  Scénario: Déploiement avec données fictives
    Étant donné le dépôt à jour
    Quand la démonstration est déployée
    Alors elle est accessible par son adresse
    Et elle ne contient que des données fictives
    Et les deux profils peuvent s'y connecter
```

### Scénarios alternatifs

```gherkin
Scénario: Rechargement du jeu fictif
    Étant donné une démonstration déployée
    Quand le jeu fictif est rechargé
    Alors les chiffres correspondent de nouveau à data/resultats_attendus.json
```

```gherkin
Scénario: Date de référence
    Étant donné la démonstration
    Quand je consulte un écran daté
    Alors la date de référence est celle du jeu fictif
```

### Scénarios d'erreur

```gherkin
Scénario: Données réelles
    Étant donné une tentative de chargement de données non fictives
    Quand le déploiement s'exécute
    Alors il est refusé
    Et le motif rappelle que seules des données fictives sont admises
```

```gherkin
Scénario: Secret dans la configuration
    Étant donné la configuration de la démonstration
    Quand je la vérifie
    Alors aucun secret n'est présent dans le dépôt
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | La démonstration sert les mêmes écrans que le développement |
| API | Le contrat OpenAPI y est publié |
| Persistance | Base chargée du seul jeu fictif |

## Notes techniques

- Déploiement sur Railway ou équivalent (contrainte CO-02, ADR-05).
- Données fictives uniquement : règle non négociable 1 du projet.
- Secrets hors du dépôt (règle 11).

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
| Valuable | Sans démonstration déployée, les deux tests dont dépend la décision ne peuvent pas être menés. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {NFR-025}

**Tech Spec**: § 11.2 Déploiement, ADR-05
