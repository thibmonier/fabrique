# US-026 — Activité à 4 semaines et intercontrat

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-002 Directeur |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-6 |

## Card

> En tant que **directeur**,
> je veux **voir l'activité prévue à 4 semaines, le besoin non couvert et l'intercontrat prévisible**,
> afin de **anticiper un recrutement ou une réaffectation plutôt que de les subir**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- L'intercontrat se présente-t-il par personne ou par profil ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Activité prévisionnelle
  Scénario: Quatre semaines d'activité
    Étant donné le jeu fictif chargé
    Quand j'ouvre l'activité prévisionnelle
    Alors quatre semaines sont affichées
    Et le taux d'activité de chacune est calculé
    Et le besoin non couvert et l'intercontrat prévisible sont visibles
```

### Scénarios alternatifs

```gherkin
Scénario: Activité complète
    Étant donné une semaine sans intercontrat
    Quand je la consulte
    Alors aucun intercontrat n'est signalé
```

```gherkin
Scénario: Besoin non couvert par profil
    Étant donné une semaine dont un profil manque
    Quand je la consulte
    Alors le besoin non couvert est attribué à ce profil
```

### Scénarios d'erreur

```gherkin
Scénario: Capacité nulle sur une semaine
    Étant donné une semaine dont la capacité vaut zéro
    Quand je consulte le taux d'activité
    Alors il est « non calculable »
    Et aucune division par zéro ne se produit
```

```gherkin
Scénario: Un chef de projet demande cette vue
    Étant donné que je suis chef de projet
    Quand je demande l'activité de l'entité
    Alors l'accès est refusé
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à dashboard-activite.html, clair et sombre |
| API | GET /api/dashboards/activite |
| Persistance | Index sur (semaine_du, statut) des affectations |

## Notes techniques

- Taux d'activité : jours facturables ÷ (jours ouvrés − absences) (docs/02).
- Intercontrat prévisible : capacité restante non affectée (docs/02).
- Réservé au rôle directeur (docs/01).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-013 |
| Bloque | US-028 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-013 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Le seul écran du prototype qui regarde devant plutôt que derrière. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-021}

**Tech Spec**: § 5.1 Module Pilotage, § 7 Sécurité
