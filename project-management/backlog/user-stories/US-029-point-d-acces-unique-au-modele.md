# US-029 — Point d'accès unique au modèle et anonymisation refusante

| | |
| --- | --- |
| Epic | EPIC-005 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-6 |

## Card

> En tant que **administrateur**,
> je veux **qu'un seul composant appelle le modèle, et qu'il refuse d'envoyer un texte dont l'anonymisation a échoué**,
> afin de **qu'aucun nom de client ni de personne ne sorte de l'application**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Que fait-on d'un texte refusé : on le signale à l'auteur, ou on le journalise seulement ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Appel au modèle
  Scénario: Anonymisation avant envoi
    Étant donné une note contenant un nom de client et un nom de personne
    Quand une synthèse est demandée
    Alors le texte envoyé au modèle ne contient ni l'un ni l'autre
    Et l'appel passe par le point d'accès unique
```

### Scénarios alternatifs

```gherkin
Scénario: Un seul point d'accès
    Étant donné le code du projet
    Quand je cherche les appels au fournisseur de modèle
    Alors un seul composant les effectue
```

```gherkin
Scénario: Texte sans donnée nominative
    Étant donné un texte ne contenant aucun nom
    Quand une synthèse est demandée
    Alors le texte est envoyé tel quel
```

### Scénarios d'erreur

```gherkin
Scénario: Anonymisation en échec
    Étant donné un texte dont l'anonymisation échoue
    Quand une synthèse est demandée
    Alors l'envoi est refusé
    Et aucune donnée n'est transmise au modèle
```

```gherkin
Scénario: Appel direct contourné
    Étant donné une tentative d'appel au modèle depuis un autre module
    Quand le contrôle de dépendances entre modules s'exécute
    Alors il échoue
    Et la livraison est refusée
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Le refus est signalé en français, sans exposer le texte refusé |
| API | Aucun endpoint public : l'appel est interne au module Assistance |
| Persistance | Journal de l'appel sans le contenu nominatif |

## Notes techniques

- Un seul point d'accès au modèle (FR-038), vérifié par le contrôle de dépendances entre modules.
- L'anonymisation refuse plutôt que d'envoyer en cas d'échec (FR-041).
- Ne jamais journaliser de données personnelles complètes (règle 11).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-021 |
| Bloque | US-030, US-031 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-021 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Sans ce verrou, chaque usage de l'IA devient une fuite potentielle. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-038, FR-041}

**Tech Spec**: § 5.1 Module Assistance, § 7 Sécurité
