# US-028 — Cohérence entre accueils, dashboards et exports

| | |
| --- | --- |
| Epic | EPIC-004 |
| Persona | P-002 Directeur |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-6 |

## Card

> En tant que **directeur**,
> je veux **qu'un chiffre affiché à deux endroits soit identique**,
> afin de **ne pas avoir à vérifier lequel des deux écrans dit vrai**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le test de cohérence s'exécute-t-il sur tous les indicateurs, ou sur une liste nommée ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Cohérence des chiffres
  Scénario: Même valeur sur deux écrans
    Étant donné le jeu fictif chargé
    Quand je compare chaque indicateur entre l'accueil et le dashboard correspondant
    Alors chaque paire de valeurs est identique
    Et aucune n'est recalculée différemment
```

### Scénarios alternatifs

```gherkin
Scénario: Même valeur par l'API
    Étant donné un indicateur affiché à l'écran
    Quand je le demande par l'API
    Alors la valeur est identique
```

```gherkin
Scénario: Même valeur dans un export
    Étant donné un indicateur affiché à l'écran
    Quand je l'exporte
    Alors la valeur exportée est identique
```

### Scénarios d'erreur

```gherkin
Scénario: Règle dupliquée dans le code
    Étant donné le code du projet
    Quand je cherche les implémentations d'une règle de calcul
    Alors il n'en existe qu'une
    Et les écrans, l'API et les exports l'appellent
```

```gherkin
Scénario: Divergence détectée
    Étant donné un écart entre deux écrans sur un même indicateur
    Quand le test de cohérence s'exécute
    Alors il échoue en nommant l'indicateur et les deux écrans
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Les écrans n'implémentent aucun calcul |
| API | L'API appelle les mêmes règles que les écrans |
| Persistance | Aucun indicateur stocké, donc aucune divergence possible par péremption |

## Notes techniques

- Test de cohérence automatisé sur la liste des indicateurs (FR-014).
- Mitigation directe du risque R-02 et de la frustration première des personas.
- Une règle de calcul vit à un seul endroit (NFR-010).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-014, US-023, US-025, US-026, US-027 |
| Bloque | Aucune |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-014, US-023, US-025, US-026, US-027 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est la raison d'être du produit : un seul chiffre, partout le même. |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-014}

**Tech Spec**: § 5.1 Module Pilotage, § 10 Stratégie de tests
