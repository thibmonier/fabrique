# US-031 — Journal de coût, plafond et interrupteur de l'IA

| | |
| --- | --- |
| Epic | EPIC-005 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-7 |

## Card

> En tant que **administrateur**,
> je veux **voir le coût de chaque appel, plafonner la dépense et pouvoir couper l'IA sans casser l'application**,
> afin de **garder la maîtrise d'une dépense variable et d'une dépendance externe**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le plafond est-il mensuel, hebdomadaire, ou par utilisateur ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Maîtrise du coût de l'IA
  Scénario: Chaque appel est journalisé
    Étant donné une synthèse demandée
    Quand l'appel au modèle aboutit
    Alors son coût est journalisé
    Et le cumul de la période est consultable
```

### Scénarios alternatifs

```gherkin
Scénario: Plafond atteint
    Étant donné un plafond de dépense atteint
    Quand une synthèse est demandée
    Alors l'appel est refusé avec un message explicite
    Et la saisie manuelle reste possible
```

```gherkin
Scénario: Interrupteur désactivé
    Étant donné l'IA désactivée
    Quand j'ouvre un point hebdomadaire
    Alors aucune fonction d'IA n'est proposée
    Et l'écran reste pleinement utilisable
```

### Scénarios d'erreur

```gherkin
Scénario: Réactivation
    Étant donné l'IA désactivée puis réactivée
    Quand je demande une synthèse
    Alors elle fonctionne de nouveau
    Et le journal de coût reprend
```

```gherkin
Scénario: Appel non journalisé
    Étant donné un appel au modèle en échec
    Quand je consulte le journal
    Alors l'échec y figure
    Et aucun appel n'échappe au journal
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Journal consultable, interrupteur dans la configuration |
| API | GET /api/assistance/journal |
| Persistance | Table de journal des appels : date, coût, résultat, sans contenu nominatif |

## Notes techniques

- Coût journalisé et plafond de dépense (FR-039).
- L'interrupteur laisse l'application pleinement utilisable (FR-040), ce qui est la mitigation du risque R-06.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-029 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-029 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Rend la dépendance au fournisseur réversible, ce qui est la condition pour l'essayer. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-039, FR-040}

**Tech Spec**: § 5.1 Module Assistance, § 11 Déploiement
