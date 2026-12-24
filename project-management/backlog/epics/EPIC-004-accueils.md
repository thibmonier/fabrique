# EPIC-004 — Accueils

| | |
| --- | --- |
| Taille | L |
| Sprints estimés | 2 |
| Lot de l'ordre de réalisation | Lot 4 — « Accueils » |

## Valeur métier

Les deux écrans d'entrée : celui du chef de projet et celui du directeur. Ils ne calculent rien de neuf — ils reprennent les règles du lot 1 et les présentent comme des décisions à prendre plutôt que comme des chiffres à lire.

Cet epic porte **PT-05** : le directeur voit-il un projet qui dérive avant son comité ? Et il porte FR-014, la cohérence, qui est la promesse centrale du produit.

## Stories

| ID | Titre | Points | Priorité | Dépend de |
| --- | --- | --- | --- | --- |
| US-023 | Accueil du chef de projet : alertes classées et expliquées | 8 | Must | US-007 |
| US-024 | Page utile sans alerte | 3 | Must | US-023 |
| US-025 | Accueil du directeur : décisions à prendre | 8 | Must | US-007, US-022 |
| US-026 | Activité à 4 semaines et intercontrat | 5 | Must | US-013 |
| US-027 | Chiffres clés de l'entité | 5 | Must | US-008, US-025 |
| US-028 | Cohérence entre accueils, dashboards et exports | 3 | Must | US-014, US-023, US-025, US-026, US-027 |
| | **Total** | **32** | | |

## Dépendances

| Sens | Epics |
| --- | --- |
| Prérequis | EPIC-001, EPIC-002, EPIC-003 |
| Dépendants | EPIC-005 |

## Minimum Marketable Feature

Les deux accueils, alertes expliquées et décisions à prendre, avec le test de cohérence qui garantit qu'ils disent la même chose que les dashboards. C'est ce qui permet de chronométrer PT-05.

**Stories incluses dans le MMF** : US-023, US-025, US-028

## Exigences couvertes

FR-014, FR-015, FR-016, FR-017, FR-018, FR-019, FR-021, FR-022
