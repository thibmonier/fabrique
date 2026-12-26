# US-010 — Fiche projet : vendu, consommé, reste à faire, atterrissage

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-1 |

## Card

> En tant que **chef de projet**,
> je veux **voir sur une seule page le vendu, le consommé, le reste à faire et l'atterrissage de mon projet, en jours**,
> afin de **comprendre l'état du projet sans recoupement manuel**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le découpage par lot apparaît-il d'emblée, ou après dépliage ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Fiche projet
  Scénario: Les quatre chiffres du projet P001
    Étant donné le jeu fictif chargé
    Quand j'ouvre la fiche du projet P001
    Alors le vendu vaut 320 jours, le consommé 214, le reste à faire 146 et l'atterrissage 360
    Et ces valeurs sont égales à celles de data/resultats_attendus.json
```

### Scénarios alternatifs

```gherkin
Scénario: Fraîcheur des données
    Étant donné la fiche d'un projet
    Quand je la consulte
    Alors la date du dernier import est visible
```

```gherkin
Scénario: Conformité au thème sombre
    Étant donné la fiche projet en thème sombre
    Quand je la compare à fiche-projet-sombre.html
    Alors le rendu est conforme à la maquette
```

### Scénarios d'erreur

```gherkin
Scénario: Projet inexistant
    Étant donné un identifiant de projet inconnu
    Quand j'ouvre sa fiche
    Alors une page d'absence explicite est affichée
```

```gherkin
Scénario: Projet d'un autre chef de projet
    Étant donné un projet qui n'est pas le mien
    Quand j'ouvre sa fiche
    Alors l'accès est refusé par un 404
    Et l'existence du projet n'est pas révélée
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Conforme à `fiche-projet.html` et `fiche-projet-sombre.html`, **validées le 24/12/2026 avant tout code, donc référence**, utilisable au clavier. La page porte **quatre cartes** : Atterrissage (avec vendu, consommé et reste en sous-ligne), Marge à terminaison (avec la marge vendue et l'écart en points), Facturé (avec sa part du contrat) et Avancement (consommé rapporté à l'atterrissage) — écart R3. Elle porte aussi, dans cet ordre, les graphiques de consommation et de staffing, l'échéancier, le détail du calcul de marge, les notes et le bouton « Remplir le point hebdomadaire » — écart R4, dont les morceaux relèvent de US-017 (graphiques), US-012 (échéancier), PRJ-04 (calcul), US-021 (notes) et US-018 (point). **Une page partielle est acceptable** ; une page qui remplace un élément validé par un autre ne l'est pas |
| API | GET /api/projets/{id} |
| Persistance | Aucun indicateur stocké : calcul à la lecture (ADR-03) |

## Notes techniques

- Les cas « non calculable » sont des états métier, pas des erreurs techniques (tech-spec § 9).
- Cas vides, en erreur et données manquantes traités (NFR-018).

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-005, US-008 |
| Bloque | US-011 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-005, US-008 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est l'écran de référence du produit : tous les chiffres y convergent. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-002}

**Tech Spec**: § 4 API, § 5.2 Interface
