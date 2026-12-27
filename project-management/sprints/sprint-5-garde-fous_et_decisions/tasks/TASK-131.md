# TASK-131 — Contrôle d'intégration continue de la section Unreleased du CHANGELOG

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | TASK-130 |
| Créée le | 2026-12-27 |

## Description

Sans contrôle, le fichier vieillira comme `api.md` a vieilli : écrit une fois, faux trois sprints
plus tard. Le contrôle échoue si `CHANGELOG.md` manque ou ne porte pas de section `Unreleased`,
sur le modèle de `scripts/ci/check-task-coverage.php`.

Il ne juge pas le contenu des entrées : il vérifie que la section du sprint en cours existe, donc
qu'un oubli se voit avant la fusion et non trois sprints après.

## Fichiers à créer ou modifier

- `scripts/ci/check-changelog.php`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Le contrôle échoue si `CHANGELOG.md` est absent
- [ ] Le contrôle échoue si la section `Unreleased` est absente
- [ ] Il tourne dans l'emploi `quality`, donc sur chaque pull request
- [ ] Supprimer la section `Unreleased` rend la CI rouge, vérifie à la main

## Scénarios d'acceptation couverts

Aucun : tâche de processus
