# EPIC-001 — Socle et calculs

| | |
| --- | --- |
| Taille | L |
| Sprints estimés | 2 |
| Lot de l'ordre de réalisation | Lot 1 — « Socle et calculs » |

## Valeur métier

Le `README.md` du projet l'énonce : « Commencer par les calculs évite de construire des écrans sur des chiffres faux. » Cet epic pose le socle technique, les imports et les règles de calcul, et vérifie les droits — c'est-à-dire tout ce dont chaque écran dépendra ensuite.

Il porte aussi la mesure qui décide de la viabilité d'ADR-03 : le calcul à la lecture tient-il la cible de deux secondes sur 50 personnes, 100 projets et 5 ans ?

## Stories

| ID | Titre | Points | Priorité | Dépend de |
| --- | --- | --- | --- | --- |
| US-001 | Socle technique et intégration continue | 5 | Must | — |
| US-002 | Veille des versions et des avis de sécurité | 3 | Must | US-001 |
| US-003 | Import CSV rejouable, erreurs ligne par ligne | 8 | Must | US-001 |
| US-004 | Correspondance d'identifiants et anomalies | 5 | Must | US-003 |
| US-005 | Calculs d'un projet : atterrissage, dérive, avancement | 5 | Must | US-001, US-003 |
| US-006 | Marges vendue et à terminaison, avec détail du calcul | 5 | Must | US-005 |
| US-007 | Statut d'un projet : seuils paramétrables et historisation | 8 | Must | US-005 |
| US-008 | Connexion et droits des deux profils, écran et API | 8 | Must | US-001 |
| US-034 | Parité écran / API et contrat OpenAPI à jour | 5 | Must | US-001, US-008 |
| | **Total** | **52** | | |

## Dépendances

| Sens | Epics |
| --- | --- |
| Prérequis | Aucun |
| Dépendants | EPIC-002, EPIC-003, EPIC-004, EPIC-005 |

## Minimum Marketable Feature

Un flux vertical complet : importer un fichier de temps, calculer l'atterrissage et la dérive d'un projet, et les afficher sur sa fiche — par l'écran et par l'API, avec les droits appliqués. C'est le *walking skeleton* : il traverse toutes les couches et prouve que la pile tient.

**Stories incluses dans le MMF** : US-001, US-003, US-005, US-008

## Exigences couvertes

FR-002, FR-004, FR-020, FR-023, FR-024, FR-025, FR-026, FR-027, FR-028, FR-029 ; NFR-004 à NFR-006, NFR-008, NFR-010 à NFR-014, NFR-019 à NFR-024, NFR-026
