# US-001 — Socle technique et intégration continue

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-1 |

## Card

> En tant que **administrateur**,
> je veux **disposer d'un socle démarrable en une commande et d'une intégration continue qui refuse le code non conforme**,
> afin de **construire les calculs sur une base vérifiée plutôt que sur des réglages improvisés**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le jeu fictif se charge-t-il au démarrage, ou par une commande séparée ?
- La date de référence réglable est-elle un paramètre d'environnement ou une commande ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Socle démarrable
  Scénario: Démarrage local en une commande
    Étant donné un poste disposant de Docker
    Quand je lance la commande de démarrage du projet
    Alors l'application répond sur son port local
    Et le jeu fictif est chargé
    Et la date de référence vaut le 18 janvier 2027
```

### Scénarios alternatifs

```gherkin
Scénario: Intégration continue au vert sur du code conforme
    Étant donné une branche dont le code respecte PER-CS 3.0 et passe PHPStan au niveau maximal
    Quand l'intégration continue s'exécute
    Alors tous les contrôles passent
    Et le contrat OpenAPI est généré
```

```gherkin
Scénario: Couverture collectée hors de FrankenPHP
    Étant donné la suite de tests du projet
    Quand l'intégration continue mesure la couverture
    Alors PHPUnit s'exécute par le SAPI CLI, hors du serveur FrankenPHP
    Et la mesure aboutit sans plantage
```

### Scénarios d'erreur

```gherkin
Scénario: Code non conforme au style
    Étant donné une branche dont le code viole PER-CS 3.0
    Quand l'intégration continue s'exécute
    Alors le contrôle de style échoue
    Et la livraison est refusée
```

```gherkin
Scénario: Erreur PHPStan tolérée par une liste d'exceptions
    Étant donné une tentative d'ajouter une liste d'erreurs tolérées
    Quand l'intégration continue s'exécute
    Alors le contrôle échoue
    Et le motif indique que le code est neuf et n'admet aucune liste d'erreurs tolérées
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Une page de santé répond, en thème clair |
| API | Le contrat OpenAPI est généré et publié par l'intégration continue |
| Persistance | La première migration crée le schéma ; le jeu fictif se charge par commande |

## Notes techniques

- Image Docker unique, FrankenPHP avec Caddy, PostgreSQL (tech-spec § 2.4, § 5.3).
- Vérifier au démarrage les extensions PHP 8.6 disponibles sous FrankenPHP (CT-02).
- PHPUnit ne s'exécute pas dans FrankenPHP : pcov y est non supporté, non thread-safe (CT-15).
- Vérifier l'existence d'un Xdebug stable pour PHP 8.6 ; à défaut, se rabattre sur la couverture de lignes (CT-16, R-16).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | Aucune |
| Bloque | US-003, US-005, US-008 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Oui |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Sans socle vérifié, chaque story suivante paie la dette de celle-ci. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {NFR-019, NFR-020, NFR-021, NFR-022, NFR-023}

**Tech Spec**: § 2.4 Pile technique, § 5.3 Infrastructure, § 10.2 Couverture, § 11.1 Contrôles
