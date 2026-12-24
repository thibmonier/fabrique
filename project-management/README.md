# Pilotage de projets — backlog

Vue d'ensemble du backlog du prototype. **Ce dossier dérive de `docs/`, il ne le
remplace pas.** En cas de contradiction, la spécification l'emporte.

| Source de référence | Contenu |
| --- | --- |
| `docs/01-specification-prototype.md` | Périmètre, exigences, droits, décision de fin de prototype |
| `docs/02-regles-de-calcul.md` | Formules, seuils, statuts |
| `docs/03-donnees.md` | Données et imports |
| `docs/04-design-system.md` | Interface, composants, graphiques |
| `docs/05-architecture.md` | Pile technique, exigences de qualité |
| `docs/06-cible.md` | Suite prévue, **à ne pas développer** |

## Chiffres du backlog

| | |
| --- | --- |
| Epics | 5 |
| User stories | 34 |
| Points | 185 |
| Exigences fonctionnelles couvertes | 41 sur 41 |
| Story la plus grosse | 8 points |
| Sprints estimés | 7, à deux semaines |

## Personas

| ID | Persona | Rôle |
| --- | --- | --- |
| P-001 | Camille Roux | Chef de projet — persona principal |
| P-002 | Dominique Vasseur | Directeur d'entité |
| P-003 | Administrateur | Imports, configuration, exploitation |

Détail, matrice persona × fonctionnalité et anti-personas : `personas.md`.

> Ces personas sont **dérivés du tableau de droits de `docs/01`**, pas
> d'entretiens. C'est une limite assumée, et c'est précisément ce que PT-04 et
> PT-05 doivent corriger.

## Epics

| ID | Epic | Points | Lot | Sprints |
| --- | --- | --- | --- | --- |
| EPIC-001 | Socle et calculs | 52 | Lot 1 | 1 à 2 |
| EPIC-002 | Projets | 49 | Lot 2 | 3 à 5 |
| EPIC-003 | Saisie | 26 | Lot 3 | 3 à 4 |
| EPIC-004 | Accueils | 32 | Lot 4 | 5 à 6 |
| EPIC-005 | Assistance et démonstration | 26 | Lot 5 | 6 à 7 |

L'ordre des lots est celui du `README.md` du projet, pas une invention du
backlog : les calculs d'abord, les écrans ensuite.

## Feuille de route

```mermaid
gantt
    dateFormat YYYY-MM-DD
    axisFormat S%W
    title Ordre des lots (durées indicatives, aucune date d'engagement)

    section Socle
    EPIC-001 Socle et calculs      :e1, 2027-01-18, 28d
    section Produit
    EPIC-002 Projets               :e2, after e1, 42d
    EPIC-003 Saisie                :e3, after e1, 28d
    section Lecture
    EPIC-004 Accueils              :e4, after e3, 28d
    EPIC-005 Assistance            :e5, after e3, 28d
```

> Les durées sont indicatives et dérivées des points, **pas des engagements**.
> La vélocité réelle n'existera qu'après la rétrospective du sprint 1. PT-08
> prévoit de mesurer l'effort par récit pendant l'implémentation : c'est cette
> mesure qui fera foi, pas ce diagramme.

## Ce qui décide de la suite

Le prototype n'a pas pour but d'être fini, mais de trancher deux questions
(`docs/01`) :

| Test | Question | Stories porteuses |
| --- | --- | --- |
| **PT-04** | Un chef de projet rend-il son point hebdomadaire en moins de dix minutes ? | US-018, US-019, US-020 |
| **PT-05** | Un directeur voit-il un projet qui dérive avant son comité ? | US-023, US-025, US-028 |

Tout le reste — pile technique, qualité du code, assistance par IA — peut être
irréprochable sans que ces deux questions soient tranchées.

## Métriques de suivi

| Métrique | Source | Cible |
| --- | --- | --- |
| Statut des stories | `.bmad/sprint-status.yaml` | Source unique de vérité |
| Couverture de branches du calcul | CI, hors FrankenPHP | ≥ 90 % |
| Couverture de lignes ailleurs | CI | ≥ 90 % |
| Temps de rendu d'un écran | Mesure sur 50 personnes, 100 projets, 5 ans | < 2 s |
| Chiffres identiques entre écrans | US-028, test automatisé | 100 % |
| Versions et avis de sécurité | US-002, une seule issue | Aucun avis critique ouvert |

## Fichiers

| Fichier | Rôle |
| --- | --- |
| `prd.md` | 41 FR et 25 NFR, chacun citant son exigence d'origine |
| `personas.md` | Personas, matrice, anti-personas |
| `tech-spec.md` | Spécification technique |
| `architecture/` | C4, ERD, API, sécurité |
| `definition-of-done.md` | Définition de terminé |
| `dependencies-matrix.md` | Dépendances, chemin critique |
| `backlog/epics/` | 5 epics |
| `backlog/user-stories/` | 34 stories |
| `sprints/sprint-1-walking_skeleton/` | Objectif et dépendances du sprint 1 |
| `analysis/` | Contraintes, risques, options techniques |
| `workflow-status.yaml` | Avancement du workflow |
