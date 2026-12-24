# US-004 — Correspondance d'identifiants et anomalies

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-2 |

## Card

> En tant que **administrateur**,
> je veux **qu'un identifiant inconnu crée une anomalie visible plutôt qu'un objet**,
> afin de **qu'aucun élément ne disparaisse silencieusement des totaux**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Qui résout une anomalie, et depuis quel écran ?
- Une correspondance se saisit-elle à la main ou s'importe-t-elle aussi ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Correspondance d'identifiants
  Scénario: Un identifiant inconnu crée une anomalie
    Étant donné un fichier de temps référençant le projet P099, inconnu
    Quand je l'importe
    Alors une anomalie est créée pour P099
    Et aucun projet n'est créé
    Et la ligne n'entre dans aucun total
```

### Scénarios alternatifs

```gherkin
Scénario: Résolution par une correspondance
    Étant donné une anomalie sur l'identifiant P099
    Quand je déclare que P099 correspond à P009
    Alors l'anomalie est résolue
    Et les lignes concernées entrent dans les totaux de P009
```

```gherkin
Scénario: Liste des anomalies ouvertes
    Étant donné plusieurs anomalies non résolues
    Quand je consulte la liste des anomalies
    Alors chacune indique sa source, son identifiant et son import d'origine
```

### Scénarios d'erreur

```gherkin
Scénario: Correspondance vers une cible inexistante
    Étant donné une anomalie sur l'identifiant P099
    Quand je déclare qu'il correspond à P999, qui n'existe pas
    Alors la correspondance est refusée
    Et l'anomalie reste ouverte
```

```gherkin
Scénario: Correspondance en conflit
    Étant donné une correspondance existante de P099 vers P009
    Quand je déclare que P099 correspond à P010
    Alors le conflit est signalé
    Et la correspondance existante n'est pas écrasée en silence
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Liste des anomalies, action de résolution |
| API | GET /api/anomalies et GET /api/correspondances |
| Persistance | Tables `anomalie` et `correspondance`, rattachées à l'import d'origine |

## Notes techniques

- Un identifiant inconnu crée une anomalie, jamais un objet (docs/03).
- L'anomalie porte l'import d'origine, pour pouvoir remonter à la ligne.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-003 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-003 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Un élément non relié qui s'ajoute en silence fausse les totaux sans que personne ne le sache. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-023}

**Tech Spec**: § 3 Modèle de données, § 9 Gestion des erreurs
