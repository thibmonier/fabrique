# TASK-113 — Série de staffing pour le graphique

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-036 |
| Estimation | 3 h |
| Dépend de | TASK-112 |
| Créée le | 2026-12-26 |

## Description

Ferme, provisoire et besoin par semaine, repris du service livré par US-013 au sprint 3 :
il est appelé, jamais recopié. Aucune migration, aucune lecture nouvelle.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/StaffingSeries.php`

## Critères de validation

- [ ] Les valeurs sont identiques à celles du tableau de `/staffing/{id}`
- [ ] Le service existant est appelé, pas dupliqué
- [ ] Les droits du staffing s'appliquent à l'identique

## Scénarios d'acceptation couverts

Le staffing par semaine
