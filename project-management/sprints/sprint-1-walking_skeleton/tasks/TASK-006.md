# TASK-006 — Contrôle des dépendances entre modules

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 3 h |
| Dépend de | TASK-003 |

## Description

Déclarer les huit modules (Projet, Temps, Suivi, Finance, Pilotage, Intégration, Assistance, Accès) et les deux couches techniques (Partagé, Web), puis interdire qu'un module écrive dans les tables d'un autre. **Pilotage ne dépend que de Partagé** : ni framework, ni base, ni entités des autres modules.

## Fichiers à créer ou modifier

- `deptrac.yaml`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Une dépendance interdite fait échouer la CI
- [ ] Pilotage n'a aucune dépendance vers Doctrine ou Symfony
