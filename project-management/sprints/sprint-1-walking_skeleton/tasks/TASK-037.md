# TASK-037 — Vérifier les versions de la pile avant de figer composer.json

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | Aucune — tâche transverse |
| Estimation | 3 h |
| Dépend de | TASK-003 |

## Description

Les versions de `docs/05-architecture.md` datent de décembre 2026 : Symfony 8.2, PHP 8.6, API Platform 5. La spécification demande elle-même de les vérifier avant de figer `composer.json`.

## Fichiers à créer ou modifier

- `composer.json`
- `docs/05-architecture.md`

## Critères de validation

- [ ] Chaque version est vérifiée à sa source
- [ ] Tout écart est consigné dans docs/05
- [ ] Aucune version n'est figée sur une hypothèse
