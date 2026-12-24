# TASK-006 — Contrôle des dépendances entre modules

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 3 h |
| Dépend de | TASK-003 |

## Description

Déclarer les sept modules (Projet, Temps, Suivi, Pilotage, Intégration, Assistance, Accès) et interdire qu'un module écrive dans les tables d'un autre. Pilotage ne dépend ni du framework ni de la base.

## Fichiers à créer ou modifier

- `deptrac.yaml`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Une dépendance interdite fait échouer la CI
- [ ] Pilotage n'a aucune dépendance vers Doctrine ou Symfony
