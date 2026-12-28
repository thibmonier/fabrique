# US-006 — Marges vendue et à terminaison, avec détail du calcul

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-001 Chef de projet |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-2 |

## Deux arbitrages, et ce qui est livré

| Date | Arbitrage |
| --- | --- |
| 27/12/2026 | Amender la story : le détail du calcul reste à l'écran, pas de route d'API |
| **28/12/2026** | **Revenu dessus** : `API-01` l'emporte, la route d'API est livrée |

La contradiction a été signalée au Product Owner le 28/12/2026 : `API-01` de `docs/01` exige de
« rendre par l'API toute action possible à l'écran », et qu'« un test échoue si une action n'a pas
d'opération ». Le `markTestSkipped` de `ChannelParityTest` était exactement ce test, et le supprimer
retirait l'échec sans combler le manque. `docs/01` n'est pas modifié.

| Ce qui est demandé | Écran | API |
| --- | --- | --- |
| Marge vendue et marge à terminaison | Livrées | Livrées (`GET /api/projets/{id}`) |
| Détail du calcul (formule, termes, résultat) | Livré, ouvert depuis le chiffre | **À livrer** : `GET /api/projets/{id}/calculs/{indicateur}` (TASK-167, TASK-168, TASK-169) |
| Marge perdue | Non affichée sur la fiche projet | Livrée (`GET /api/projets/{id}`) |

Deux manques mis au jour en passant, tous deux traités par `TASK-169` :

- le masquage du coût journalier dans le détail n'est vérifié qu'à l'écran
  (`MarginDetailMaskingTest`), pas sur les deux accès ;
- la marge vendue n'a aucun test qui compare l'écran et l'API.

## Card

> En tant que **chef de projet**,
> je veux **comparer la marge vendue et la marge à terminaison, et ouvrir le détail du calcul depuis le chiffre**,
> afin de **comprendre ce que ma dérive coûte, et pouvoir l'expliquer**.

## Requalifiée après le sprint 1

`US-005` a livré **le calcul des deux marges et leur exposition par l'API**
(`marge_vendue` et `marge_terminaison` dans `IndicatorsPayload`, couverts par
`CalculationTest` et `ProjectIndicatorsApiTest`). Le masquage du coût journalier
existe aussi, dans `src/Acces/Masking/CostTotalMasker.php`, livré par `US-008`.

Il reste donc :

- **afficher les deux marges sur la fiche projet**, qui n'en montre aucune
  aujourd'hui ;
- **ouvrir le détail du calcul depuis le chiffre** ;
- **masquer le coût journalier dans ce détail** pour un chef de projet, en appelant
  le masqueur existant et sans en écrire un second.

Les points passent de 5 à 3 : le calcul, qui en portait l'essentiel, est fait.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le détail du calcul montre-t-il les termes intermédiaires, ou seulement la formule ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Marges d'un projet
  Scénario: Marges du projet P001
    Étant donné le jeu fictif chargé
    Quand je consulte le projet P001
    Alors la marge vendue vaut 35,9 %
    Et la marge à terminaison vaut 27,9 %
    Et l'écart entre les deux est affiché
```

### Scénarios alternatifs

```gherkin
Scénario: Détail du calcul
    Étant donné la marge à terminaison affichée
    Quand je l'ouvre
    Alors la formule, ses termes et son résultat sont présentés
```

```gherkin
Scénario: Marge perdue sur un projet en dérive
    Étant donné le projet P001 dont l'atterrissage dépasse le vendu de 40 jours
    Quand je consulte sa marge perdue
    Alors elle vaut 16 400 €
```

### Scénarios d'erreur

```gherkin
Scénario: Un chef de projet n'accède pas au coût journalier
    Étant donné que je suis chef de projet
    Quand j'ouvre le détail du calcul d'une marge
    Alors le coût journalier par profil n'y figure pas
    Et le résultat reste affiché
```

```gherkin
Scénario: Projet d'un autre chef de projet
    Étant donné un projet qui n'est pas le mien
    Quand j'en demande la marge par l'API
    Alors la réponse est 404
    Et elle ne révèle pas l'existence du projet
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Marges sur la fiche projet, détail ouvrable depuis le chiffre |
| API | Les marges dans GET /api/projets/{id} ; le détail par GET /api/projets/{id}/calculs/{indicateur} |
| Persistance | Coût journalier par profil et date d'effet, lu par le calcul |

## Notes techniques

- Formules de docs/02 : marge vendue, marge à terminaison, marge perdue.
- Le coût journalier est une donnée réservée au directeur (NFR-004) : le filtrage descend dans le détail du calcul.
- Marge totale de l'entité : jamais la moyenne des marges (docs/02).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-005 |
| Bloque | US-014 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-005 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est le chiffre qui traduit une dérive en euros, donc celui qui déclenche une décision. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-004}

**Tech Spec**: § 5.1 Module Pilotage, § 7 Sécurité
