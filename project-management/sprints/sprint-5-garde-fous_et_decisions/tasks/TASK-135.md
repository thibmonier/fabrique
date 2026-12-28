# TASK-135 — `.dockerignore` en liste blanche et l'emploi vérifie /santé, /connexion et un actif

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-134 |
| Créée le | 2026-12-27 |

## Description

`.dockerignore` passe en liste blanche : tout est exclu, puis seuls les chemins dont l'image a
besoin sont réintroduits. L'emploi `production-image` vérifie trois choses au lieu d'une : la page
de santé, la page de connexion (celle qui tombait en 500 faute d'actifs) et un actif servi depuis
`public/assets`.

Le troisième contrôle est celui qui manquait : `/connexion` tombait parce qu'un actif de
fournisseur n'avait pas été installé, et rien ne regardait les actifs eux-mêmes.

## Fichiers à créer ou modifier

- `.dockerignore`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] `.dockerignore` exclut tout puis réintroduit les chemins nécessaires
- [ ] L'emploi vérifie `/sante`, `/connexion` et un actif de `public/assets`
- [ ] L'image de production se construit et démarre toujours
- [ ] La durée de l'emploi reste sous deux minutes

## Scénarios d'acceptation couverts

Aucun : tâche de processus
