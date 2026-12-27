# US-035 — Une grille unique, et la fiche qui l'habite : quatre cartes décidées

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-4 |

## Card

> En tant que **chef de projet**,
> je veux **que chaque écran soit composé comme sa maquette, et non empilé**,
> afin de **lire une page d'un coup d'œil au lieu de la parcourir de haut en bas**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- La rangée d'indicateurs compte-t-elle toujours quatre cartes, ou s'adapte-t-elle au nombre de chiffres ?
- Le titre d'une page énonce-t-il toujours un constat, même quand la page n'a rien à signaler ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Composition des écrans
  Scénario: Une rangée d'indicateurs sans trou
    Étant donné la fiche du projet P001
    Quand je l'ouvre en 1440 px de large
    Alors les cartes d'indicateur forment une seule rangée complète
    Et aucune carte ne porte de zone vide sous son contenu
```

### Scénarios alternatifs

```gherkin
Scénario: Une colonne en écran étroit
    Étant donné le même écran ouvert en 390 px de large
    Quand je le parcours
    Alors les régions se suivent sur une seule colonne
    Et aucun défilement horizontal n'apparaît en dehors des tableaux
```

### Scénarios d'erreur

```gherkin
Scénario: Un titre de page qui n'énonce rien
    Étant donné un écran dont le titre serait une simple étiquette
    Quand le contrôle de composition s'exécute
    Alors il échoue en nommant l'écran et son titre
```

```gherkin
Scénario: Une carte d'indicateur isolée
    Étant donné une rangée qui ne porterait qu'une seule carte
    Quand je l'ouvre
    Alors cette carte ne s'étire pas sur toute la largeur
```

### Scénarios repris de la fiche projet

La grille ne se mesure que sur un écran qui l'habite. La fiche en est la preuve : tant qu'elle
porte six cartes de chiffres bruts, aucune rangée ne peut être complète. Ces scénarios étaient
ceux de US-037, fusionnée ici le 26/12/2026 pour que cette story soit vérifiable seule.

```gherkin
Scénario: Quatre cartes, dans l'ordre validé
    Étant donné le projet P001 et le jeu fictif
    Quand j'ouvre sa fiche
    Alors quatre cartes d'indicateur sont affichées
    Et elles portent l'atterrissage, la marge à terminaison, le facturé et l'avancement
```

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
| Interface | Quatre cartes sur la fiche, dans l'ordre de `fiche-projet.html`, **validée le 24/12/2026** : Atterrissage (`360 j`, pastille de dérive, « 214 consommés + 146 restants, pour 320 vendus »), Marge à terminaison (`27,9 %`, « Vendue à 35,9 % · écart de −8,0 points »), Facturé (`122 880 €`, « 60 % du contrat de 204 800 € »), Avancement (`59 %`). Le code en porte six, dont aucune pour le facturé ni l'avancement — écart R3 du 26/12/2026. Et une grille déclarée une seule fois dans `app.css` : rangée d'indicateurs, découpe deux tiers / un tiers, carte à la hauteur de son contenu (`align-items: start`). Le titre d'une page énonce un constat, comme « 3 alertes sur vos 4 projets » de `accueil-chef-de-projet.html` et « Il manque 30 jours de staffing sur 8 semaines » de `fiche-projet.html`, **validées le 24/12/2026** ; une carte posée sur un tableau garde un titre descriptif |
| API | `GET /api/projets/{id}` expose le facturé et l'avancement comme l'écran, parité vérifiée |
| Persistance | Aucune migration |

## Notes techniques

- `app.css` ne connaît aujourd'hui que `repeat(auto-fit, minmax(220px, 1fr))`, qui fabrique une
  rangée de quatre puis une rangée de deux dès qu'un écran porte six cartes : c'est l'origine
  mesurée du trou de la fiche projet.
- La grille s'écrit une fois et s'applique partout : une story qui refabrique sa mise en page
  rouvre la dérive que ce sprint ferme.
- Aucune dépendance à Node : `docs/05` fixe AssetMapper sans étape de construction.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | *aucune* |
| Bloque | US-036, US-023 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Oui — et c'est la raison de la fusion : séparée, la grille n'était pas vérifiable sans les quatre cartes |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Chaque écran livré ensuite hérite de la composition au lieu de la réinventer |
| Estimable | Oui — 8 points, 5 + 3 après la fusion de US-037 |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 9 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {NFR-017, NFR-018, NFR-006, FR-002, FR-004}

**Tech Spec**: § 6 Interface
