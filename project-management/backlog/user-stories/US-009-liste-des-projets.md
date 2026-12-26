# US-009 — Liste des projets triée par dérive

| | |
| --- | --- |
| Epic | EPIC-002 |
| Persona | P-001 Chef de projet |
| Points | 5 |
| MoSCoW | Must |
| Sprint | sprint-3 |

## Card

> En tant que **chef de projet**,
> je veux **voir mes projets avec leur santé, leur dérive, leur marge et leur prochain jalon, triés par dérive**,
> afin de **savoir lequel traiter en premier sans ouvrir chaque fiche**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- Le tri par dérive s'applique-t-il aussi aux projets « non calculables » ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Liste des projets
  Scénario: Tri par dérive par défaut
    Étant donné que je suis chef de projet avec quatre projets
    Quand j'ouvre la liste des projets
    Alors je vois mes quatre projets et aucun autre
    Et ils sont triés par dérive décroissante
    Et chacun affiche santé, dérive, marge et prochain jalon
```

### Scénarios alternatifs

```gherkin
Scénario: Le directeur voit les douze projets
    Étant donné que je suis directeur
    Quand j'ouvre la liste des projets
    Alors je vois les douze projets
```

```gherkin
Scénario: Changement de tri
    Étant donné la liste des projets
    Quand je trie par prochain jalon
    Alors l'ordre suit la date de jalon
    Et le tri choisi est conservé pendant la navigation
```

### Scénarios d'erreur

```gherkin
Scénario: Aucun projet
    Étant donné un chef de projet sans projet
    Quand j'ouvre la liste
    Alors un état vide explicite est affiché
    Et aucun tableau vide n'est présenté
```

```gherkin
Scénario: Dérive non calculable
    Étant donné un projet dont les jours vendus valent zéro
    Quand j'ouvre la liste
    Alors sa dérive affiche « non calculable »
    Et il est orange
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Tableau trié, ligne cliquable, état vide. **Onze colonnes, dans cet ordre** : Projet, Chef de projet (avec le type de contrat dessous), Santé, Vendu, Consommé, Reste, Atterrissage, Dérive, 8 semaines (mini-courbe avec le budget vendu en pointillé), Marge finale (la marge vendue dessous), Prochain jalon. Les cellules numériques portent le nombre nu, l'unité se dit une fois dans l'en-tête. Référence : le tableau « Les 12 projets actifs » de `dashboard-projets.html`, **validée le 24/12/2026, qui fait autorité** ; `liste-projets.html` et `liste-projets-sombre.html` ne servent que l'intégration |
| API | GET /api/projets?tri=derive, paginé |
| Persistance | Index sur chef_de_projet_id pour le filtrage des droits |

## Notes techniques

- Tri par dérive par défaut (FR-001).
- Le filtrage des droits précède le tri, jamais l'inverse.
- Composants docs/04 : pastille de statut, tableau avec tri et état vide.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-007, US-008 |
| Bloque | US-014 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-007, US-008 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | C'est le point d'entrée du travail quotidien du chef de projet. |
| Estimable | Oui — 5 points |
| Sized | Oui — 5 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-001}

**Tech Spec**: § 4 API, § 7 Sécurité
