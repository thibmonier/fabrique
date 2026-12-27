# Tâches — Sprint 4, « L'application ressemble à ses maquettes »

27 tâches, 92 heures, 24 points. Les identifiants suivent TASK-102, dernière du sprint 3.

**L'ordre n'est pas indicatif.** US-035 pose la grille ; tout le reste en hérite. Lancer une
autre story avant elle, c'est la laisser refabriquer sa mise en page, et rouvrir la dérive que
ce sprint ferme.

## US-035 — Une grille unique, des cartes à la taille de leur contenu (5 pts)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-103 | `[TEST]` | Tests de composition : rangée d'indicateurs, deux colonnes, écran étroit | 4 h | — |
| TASK-104 | `[FE-WEB]` | La grille, déclarée une seule fois dans app.css | 4 h | TASK-103 |
| TASK-105 | `[FE-WEB]` | Appliquer la grille aux six écrans existants, sans toucher à leur contenu | 4 h | TASK-104 |
| TASK-106 | `[FE-WEB]` | Les titres de page énoncent un constat | 3 h | TASK-105 |
| TASK-107 | `[DOC]` | docs/04 : la grille, et la nuance constat / descriptif | 2 h | TASK-106 |
| TASK-108 | `[TEST]` | Capture comparée à la maquette validée, clair et sombre | 3 h | TASK-107 |

**Total : 20 h**

## US-036 — Les deux graphiques de la fiche, en SVG servi par le serveur (8 pts)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-109 | `[TEST]` | Tests du graphique de consommation, avant son code | 4 h | TASK-104 |
| TASK-110 | `[BE]` | Série de consommation cumulée, en PHP pur | 4 h | TASK-109 |
| TASK-111 | `[FE-WEB]` | Le tracé SVG du graphique de consommation | 5 h | TASK-110 |
| TASK-112 | `[TEST]` | Tests du graphique de staffing, avant son code | 3 h | TASK-111 |
| TASK-113 | `[BE]` | Série de staffing pour le graphique | 3 h | TASK-112 |
| TASK-114 | `[FE-WEB]` | Le tracé SVG du graphique de staffing | 4 h | TASK-113 |
| TASK-115 | `[FE-WEB]` | Les séries tiennent 3:1 en clair et en sombre | 3 h | TASK-114 |
| TASK-116 | `[TEST]` | Panther : les deux graphiques dans les deux thèmes | 4 h | TASK-115 |

**Total : 30 h**

## US-023 — Accueil du chef de projet : alertes classées et à faire (8 pts)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-117 | `[TEST]` | Tests de l'accueil : alertes classées, règle, seuil, lien | 4 h | TASK-104 |
| TASK-118 | `[BE]` | Service d'alertes de l'accueil | 5 h | TASK-117 |
| TASK-119 | `[FE-WEB]` | La région Alertes de l'accueil | 4 h | TASK-118 |
| TASK-120 | `[BE]` | « À faire cette semaine » : la liste d'actions | 4 h | TASK-118 |
| TASK-121 | `[FE-WEB]` | La région « À faire cette semaine », avec ses boutons | 3 h | TASK-120 |
| TASK-122 | `[FE-WEB]` | Les quatre indicateurs de l'accueil, sans leur courbe | 3 h | TASK-121 |
| TASK-123 | `[TEST]` | Droits de l'accueil, prouvés par mutation | 3 h | TASK-122 |
| TASK-124 | `[DOC]` | docs/04 : l'accueil au tableau écran, maquette, story | 1 h | TASK-123 |

**Total : 27 h**

## US-035 (suite) — La fiche porte les quatre cartes décidées

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-125 | `[TEST]` | Tests des quatre cartes de la fiche, avant leur code | 3 h | TASK-111 |
| TASK-126 | `[BE]` | Facturé et avancement, dans le service de la fiche et dans l'API | 4 h | TASK-125 |
| TASK-127 | `[FE-WEB]` | Les quatre cartes dans le gabarit de la fiche | 3 h | TASK-126 |
| TASK-128 | `[TEST]` | Parité écran / API des quatre grandeurs | 2 h | TASK-127 |

**Total : 12 h**

## Transverse — Tâche transverse

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-129 | `[OPS]` | Contrôle de composition en intégration continue | 3 h | TASK-108 |

**Total : 3 h**

## Dépendances

```mermaid
graph LR
    T103 --> T104
    T104 --> T105
    T105 --> T106
    T106 --> T107
    T107 --> T108
    T104 --> T109
    T109 --> T110
    T110 --> T111
    T111 --> T112
    T112 --> T113
    T113 --> T114
    T114 --> T115
    T115 --> T116
    T104 --> T117
    T117 --> T118
    T118 --> T119
    T118 --> T120
    T120 --> T121
    T121 --> T122
    T122 --> T123
    T123 --> T124
    T111 --> T125
    T125 --> T126
    T126 --> T127
    T127 --> T128
    T108 --> T129
```

`T111 --> T125` et `T126 --> T127` ne sont pas des dépendances fonctionnelles : US-035 et US-036
écrivent toutes deux dans `templates/acces/projet.html.twig`. Elles sont séquencées pour éviter le
conflit de fusion qu'a connu le sprint 3.

TASK-125 à TASK-128 portaient le titre de US-037, absorbée par US-035 le 26/12/2026 : ce document
la nommait encore jusqu'à la clôture du sprint, le 27/12/2026. Les quatre tâches ont toujours été
enregistrées sous US-035 dans `.bmad/sprint-status.yaml`.

## Répartition par type

| Type | Tâches | Heures |
| --- | --- | --- |
| `[FE-WEB]` Frontend | 10 | 36 h |
| `[TEST]` Tests | 9 | 30 h |
| `[BE]` Backend | 5 | 20 h |
| `[DOC]` Documentation | 2 | 3 h |
| `[OPS]` DevOps | 1 | 3 h |

## Conventions

- Identifiant `TASK-NNN`, taille de 1 h à 5 h.
- Les statuts vivent dans `.bmad/sprint-status.yaml`, jamais ici : `to-do`, `in-progress`, `review`, `done`, `blocked`.
- **Chaque scénario d'acceptation est couvert par au moins une tâche nommée**, vérifié par `scripts/ci/check-task-coverage.php` : 20 sur 20.
- Les tâches `[TEST]` d'une règle de calcul ou d'une composition précèdent son code, et la phase rouge se constate.
- Chaque écran touché est comparé à sa maquette **par capture**, pas par lecture de code.
