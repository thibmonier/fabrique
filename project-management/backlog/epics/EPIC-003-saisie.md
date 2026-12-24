# EPIC-003 — Saisie

| | |
| --- | --- |
| Taille | L |
| Sprints estimés | 2 |
| Lot de l'ordre de réalisation | Lot 3 — « Saisie » |

## Valeur métier

Tout ce que le chef de projet produit : le point hebdomadaire, les cotations, la confiance, les notes et les demandes d'arbitrage.

Cet epic porte **PT-04**, l'un des deux tests dont dépend la décision de fin de prototype : le point hebdomadaire est-il assez rapide à remplir pour être tenu ? Le préremplissage (US-018) est la story dont ce test dépend entièrement.

## Stories

| ID | Titre | Points | Priorité | Dépend de |
| --- | --- | --- | --- | --- |
| US-018 | Point hebdomadaire prérempli | 8 | Must | US-011 |
| US-019 | Cotation des quatre axes avec tendance | 5 | Must | US-018 |
| US-020 | Confiance dans le prochain jalon | 3 | Must | US-018 |
| US-021 | Fil de notes partagé | 5 | Must | US-010 |
| US-022 | Demande d'arbitrage et réponse | 5 | Must | US-010 |
| | **Total** | **26** | | |

## Dépendances

| Sens | Epics |
| --- | --- |
| Prérequis | EPIC-002 |
| Dépendants | EPIC-004, EPIC-005 |

## Minimum Marketable Feature

Le point hebdomadaire prérempli et coté, de bout en bout. C'est le strict nécessaire pour chronométrer PT-04 avec de vrais utilisateurs.

**Stories incluses dans le MMF** : US-018, US-019, US-020

## Exigences couvertes

FR-007, FR-008, FR-009, FR-010, FR-011
