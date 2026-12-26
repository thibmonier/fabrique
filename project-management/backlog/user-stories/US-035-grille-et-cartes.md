# US-035 — Une grille unique, des cartes à la taille de leur contenu

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 5 |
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
Scénario: Deux colonnes inégales
    Étant donné un écran qui porte une région principale et une région secondaire
    Quand je l'ouvre en 1440 px de large
    Alors la région principale occupe environ deux tiers de la largeur
    Et la région secondaire occupe environ un tiers
```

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

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Une grille déclarée une seule fois dans `app.css` : rangée d'indicateurs, découpe deux tiers / un tiers, carte à la hauteur de son contenu (`align-items: start`). Le titre d'une page énonce un constat, comme « 3 alertes sur vos 4 projets » de `accueil-chef-de-projet.html` et « Il manque 30 jours de staffing sur 8 semaines » de `fiche-projet.html`, **validées le 24/12/2026** ; une carte posée sur un tableau garde un titre descriptif |
| API | Sans objet |
| Persistance | Sans objet |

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
| Bloque | US-036, US-023, US-037 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Oui — aucune dépendance |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Chaque écran livré ensuite hérite de la composition au lieu de la réinventer |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {NFR-017, NFR-018}

**Tech Spec**: § 6 Interface
