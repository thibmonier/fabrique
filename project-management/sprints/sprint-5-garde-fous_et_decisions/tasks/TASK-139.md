# TASK-139 — Le même contrôle exige Décisions applicables dans toute story ready-for-dev

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-138 |
| Créée le | 2026-12-27 |

## Description

Second volet de l'action 4. Le contrôle échoue si une story en `ready-for-dev` ou au-delà ne porte
pas de champ « Décisions applicables ». La porte agit la ou la contradiction naît : à l'écriture de
la story, pas à l'audit.

Les deux stories du sprint 5 reçoivent le champ dans la foulée, sinon le contrôle serait rouge des
sa première exécution.

## Fichiers à créer ou modifier

- `scripts/ci/check-decision-coherence.php`
- `project-management/backlog/user-stories/US-038-integration-continue-proportionnee.md`
- `project-management/backlog/user-stories/US-024-page-utile-sans-alerte.md`

## Critères de validation

- [ ] Le contrôle lit le statut dans `.bmad/sprint-status.yaml`, jamais dans le markdown
- [ ] Il échoue en nommant la story sans champ
- [ ] US-038 et US-024 portent le champ, avec les ADR qui les contraignent
- [ ] Les stories au statut `backlog` ne sont pas concernées

## Scénarios d'acceptation couverts

Aucun : tâche de processus
