# EPIC-002 — Projets

| | |
| --- | --- |
| Taille | XL |
| Sprints estimés | 3 |
| Lot de l'ordre de réalisation | Lot 2 — « Projets » |

## Valeur métier

Les écrans par lesquels passe le travail sur un projet : la liste, la fiche, l'échéancier, le staffing et le dashboard. C'est ici que les calculs du lot 1 deviennent visibles, et que les droits des deux profils s'éprouvent sur de vrais écrans.

L'exigence la plus exigeante de cet epic n'est pas un écran mais une cohérence : un chiffre affiché à deux endroits doit être identique (FR-014).

## Stories

| ID | Titre | Points | Priorité | Dépend de |
| --- | --- | --- | --- | --- |
| US-009 | Liste des projets triée par dérive | 5 | Must | US-007, US-008 |
| US-010 | Fiche projet : vendu, consommé, reste à faire, atterrissage | 5 | Must | US-005, US-008 |
| US-011 | Saisie du reste à faire par lot, historisée | 5 | Must | US-010 |
| US-012 | Échéancier de facturation et alerte de retard | 5 | Must | US-007 |
| US-013 | Staffing prévu à 8 semaines, ferme et provisoire | 5 | Must | US-003 |
| US-014 | Dashboard Projets : projets qui dérivent et leur coût | 8 | Must | US-006, US-009 |
| US-015 | Filtres du dashboard appliqués aux totaux, graphiques et liste | 8 | Must | US-014 |
| US-016 | Thème clair par défaut et choix conservé | 3 | Must | US-008 |
| US-017 | Graphiques en clair forcé, palette par thème et export en clair | 5 | Must | US-016 |
| | **Total** | **49** | | |

## Dépendances

| Sens | Epics |
| --- | --- |
| Prérequis | EPIC-001 |
| Dépendants | EPIC-004 |

## Minimum Marketable Feature

La liste des projets et la fiche projet, avec les droits des deux profils. À ce stade, un chef de projet et un directeur peuvent déjà lire l'état réel du portefeuille — ce que PT-05 cherche à vérifier.

**Stories incluses dans le MMF** : US-009, US-010, US-016

## Exigences couvertes

FR-001, FR-002, FR-003, FR-005, FR-006, FR-012, FR-013, FR-030 à FR-034
