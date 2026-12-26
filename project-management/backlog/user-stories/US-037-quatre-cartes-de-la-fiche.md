# US-037 — La fiche porte les quatre cartes décidées, et non six chiffres bruts

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 3 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **que la fiche ouvre sur quatre chiffres qui répondent à une question**,
> afin de **savoir où en est le projet sans recomposer moi-même ses ingrédients**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le vendu, le consommé et le reste à faire se lisent-ils en sous-ligne de l'atterrissage, ou dans le détail du calcul ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Les quatre cartes de la fiche
  Scénario: Quatre cartes, dans l'ordre validé
    Étant donné le projet P001 et le jeu fictif
    Quand j'ouvre sa fiche
    Alors quatre cartes d'indicateur sont affichées
    Et elles portent l'atterrissage, la marge à terminaison, le facturé et l'avancement
```

### Scénarios alternatifs

```gherkin
Scénario: Les chiffres bruts restent lisibles
    Étant donné la même fiche
    Quand je lis la carte de l'atterrissage
    Alors le vendu, le consommé et le reste à faire y figurent en sous-ligne
```

```gherkin
Scénario: Le facturé rapporté au contrat
    Étant donné la même fiche
    Quand je lis la carte du facturé
    Alors sa part du montant du contrat est indiquée
```

### Scénarios d'erreur

```gherkin
Scénario: Avancement non calculable
    Étant donné un projet dont l'atterrissage n'est pas calculable
    Quand j'ouvre sa fiche
    Alors la carte de l'avancement dit « non calculable » et son motif
    Et elle ne porte aucune couleur de statut
```

```gherkin
Scénario: Coût journalier masqué
    Étant donné que je n'ai pas le droit de voir le coût journalier
    Quand j'ouvre la fiche
    Alors les quatre cartes restent affichées
    Et aucun coût journalier n'en est déductible
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Quatre cartes, dans l'ordre de `fiche-projet.html`, **validée le 24/12/2026** : Atterrissage (`360 j`, pastille de dérive, « 214 consommés + 146 restants, pour 320 vendus »), Marge à terminaison (`27,9 %`, « Vendue à 35,9 % · écart de −8,0 points »), Facturé (`122 880 €`, « 60 % du contrat de 204 800 € »), Avancement (`59 %`, « Consommé rapporté à l'atterrissage »). Le code en porte six aujourd'hui, dont aucune pour le facturé ni l'avancement — écart R3 du 26/12/2026 |
| API | `GET /api/projets/{id}` expose les quatre mêmes grandeurs, parité vérifiée |
| Persistance | Aucune migration |

## Notes techniques

- L'avancement est le consommé rapporté à l'atterrissage (`docs/02`) : il n'est pas calculable
  quand l'atterrissage ne l'est pas, et la règle du tiret seul de `docs/04` s'applique.
- Le facturé vient de l'échéancier (US-012) ; le montant du contrat est celui de `projets`.
- NFR-006 reste tenue : aucune des quatre cartes ne permet de déduire un coût journalier.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-035 |
| Bloque | *aucune* |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-035 pour la composition |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Ferme l'écart R3, le plus visible de la fiche |
| Estimable | Oui — 3 points |
| Sized | Oui — 3 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-002, FR-004, NFR-006, NFR-017}

**Tech Spec**: § 6 Interface
