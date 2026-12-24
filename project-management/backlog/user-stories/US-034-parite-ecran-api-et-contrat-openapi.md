# US-034 — Parité écran / API et contrat OpenAPI à jour

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-2 |

## Card

> En tant que **administrateur**,
> je veux **qu'un test échoue dès qu'une action possible à l'écran n'a pas son opération d'API documentée**,
> afin de **que l'API reste un vrai accès au produit et non une façade partielle**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Comment l'inventaire des actions d'écran est-il tenu : annoté dans le code, ou listé dans un fichier ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Parité écran / API
  Scénario: Chaque action d'écran a son opération
    Étant donné l'inventaire des actions possibles à l'écran
    Quand le test de parité s'exécute
    Alors chaque action possède une opération d'API correspondante
    Et chaque opération figure dans le contrat OpenAPI
```

### Scénarios alternatifs

```gherkin
Scénario: Contrat régénéré à chaque livraison
    Étant donné une modification d'une opération d'API
    Quand l'intégration continue s'exécute
    Alors le contrat OpenAPI est régénéré
    Et il correspond au code livré
```

```gherkin
Scénario: Erreurs documentées
    Étant donné le contrat OpenAPI
    Quand j'examine une opération
    Alors ses réponses d'erreur y figurent au format RFC 9457
    Et son mode d'authentification est indiqué
```

### Scénarios d'erreur

```gherkin
Scénario: Action d'écran sans opération
    Étant donné une nouvelle action ajoutée à un écran sans opération d'API
    Quand le test de parité s'exécute
    Alors il échoue en nommant l'action manquante
    Et la livraison est refusée
```

```gherkin
Scénario: Contrat OpenAPI périmé
    Étant donné un contrat OpenAPI qui ne correspond plus au code
    Quand l'intégration continue s'exécute
    Alors elle échoue
    Et le motif indique l'écart constaté
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | L'inventaire des actions d'écran est tenu à jour avec les écrans |
| API | Chaque action a son opération, documentée dans OpenAPI avec ses erreurs |
| Persistance | Aucune |

## Notes techniques

- Un test échoue si une action n'a pas d'opération (FR-027).
- Contrat OpenAPI à jour à chaque livraison (FR-029, NFR-024).
- Erreurs au format RFC 9457 (tech-spec § 9).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-001, US-008 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-001, US-008 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Sans ce test, la parité se dégrade au premier écran ajouté dans l'urgence. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-027, FR-029, NFR-024}

**Tech Spec**: § 4 API, § 9 Gestion des erreurs, § 11.1 Contrôles
