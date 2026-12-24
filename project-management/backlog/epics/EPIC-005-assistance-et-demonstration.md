# EPIC-005 — Assistance et démonstration

| | |
| --- | --- |
| Taille | L |
| Sprints estimés | 2 |
| Lot de l'ordre de réalisation | Lot 5 — « Synthèse IA et démonstration » |

## Valeur métier

La seule partie du produit où un modèle d'IA intervient, et la mise à disposition de la démonstration.

L'epic est construit autour d'une inversion : l'enjeu n'est pas d'ajouter de l'IA, c'est de l'encadrer. Un seul point d'accès, une anonymisation qui refuse plutôt que d'envoyer, un coût journalisé, un interrupteur, et la garantie qu'aucun chiffre n'en provient. US-029 est le verrou dont tout le reste dépend.

## Stories

| ID | Titre | Points | Priorité | Dépend de |
| --- | --- | --- | --- | --- |
| US-029 | Point d'accès unique au modèle et anonymisation refusante | 8 | Must | US-021 |
| US-030 | Synthèse proposée, validée par le chef de projet | 5 | Must | US-018, US-029 |
| US-031 | Journal de coût, plafond et interrupteur de l'IA | 5 | Must | US-029 |
| US-032 | Aucun chiffre ne vient du modèle | 3 | Must | US-029 |
| US-033 | Déploiement de la démonstration | 5 | Must | US-001 |
| | **Total** | **26** | | |

## Dépendances

| Sens | Epics |
| --- | --- |
| Prérequis | EPIC-001, EPIC-003 |
| Dépendants | Aucun |

## Minimum Marketable Feature

Le point d'accès unique avec son anonymisation, et la synthèse proposée puis validée. Déployés sur la démonstration, ils permettent de juger si l'assistance fait réellement gagner du temps sur le point hebdomadaire.

**Stories incluses dans le MMF** : US-029, US-030, US-033

## Exigences couvertes

FR-035 à FR-041 ; NFR-025
