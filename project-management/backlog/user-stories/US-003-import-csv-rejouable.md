# US-003 — Import CSV rejouable, erreurs ligne par ligne

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-1 |

## Card

> En tant que **administrateur**,
> je veux **importer un fichier CSV et voir, ligne par ligne, ce qui a été créé, mis à jour ou rejeté**,
> afin de **corriger un export et le rejouer sans craindre de créer des doublons**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Un import partiel doit-il pouvoir être annulé, ou seulement rejoué ?
- Faut-il un aperçu avant validation, ou l'import est-il direct ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Import CSV
  Scénario: Import d'un fichier conforme
    Étant donné un fichier temps.csv au format de docs/03
    Quand je l'importe
    Alors chaque ligne connue est mise à jour et aucune n'est dupliquée
    Et le compte rendu indique les lignes lues, créées, mises à jour et rejetées
    Et l'import conserve sa date et son auteur
```

### Scénarios alternatifs

```gherkin
Scénario: Rejeu du même fichier
    Étant donné un fichier déjà importé
    Quand je l'importe une seconde fois à l'identique
    Alors le résultat est le même qu'après le premier import
    Et aucune ligne n'est dupliquée
```

```gherkin
Scénario: Une ligne a disparu du nouveau fichier
    Étant donné un fichier dont une ligne présente au précédent import est absente
    Quand je l'importe
    Alors cette ligne est signalée
    Et rien n'est supprimé
```

### Scénarios d'erreur

```gherkin
Scénario: Une ligne est en erreur
    Étant donné un fichier dont la ligne 118 porte une date invalide
    Quand je l'importe
    Alors la ligne 118 est rejetée avec son numéro et son motif
    Et les autres lignes sont importées
```

```gherkin
Scénario: Doublon exact dans le fichier
    Étant donné le fichier cas-limites/temps.csv qui contient un doublon exact
    Quand je l'importe
    Alors le doublon est ignoré
    Et le compte rendu le mentionne
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Écran de dépôt, compte rendu lisible, erreurs listées par numéro de ligne |
| API | POST /api/imports et GET /api/imports/{id}, conformes au schéma de architecture/api.md |
| Persistance | Clés d'unicité de docs/03 posées comme contraintes de base |

## Notes techniques

- Format commun : CSV, UTF-8, séparateur `;`, décimales avec un point, dates `AAAA-MM-JJ`, semaine désignée par la date de son lundi (ADR-04).
- La rejouabilité se vérifie par la clé d'unicité de chaque fichier, pas par un contrôle applicatif ad hoc.
- Un import ne supprime rien ; une ligne absente est signalée (docs/03).
- Jeux de test : data/cas-limites/temps.csv.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-001 |
| Bloque | US-004, US-005 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-001 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Tous les chiffres du produit viennent de ces fichiers : un import approximatif fausse tout le reste. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-024, FR-025, FR-026}

**Tech Spec**: § 3 Modèle de données, § 4 API, § 9 Gestion des erreurs, ADR-04
