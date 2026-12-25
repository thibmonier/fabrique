# TASK-063 — Workflow planifié qui ouvre une seule issue

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-002 |
| Estimation | 4 h |
| Dépend de | TASK-062 |
| Créée le | 2026-12-25 |

## Description

Le besoin exprimé : un passage régulier, regroupé dans une issue unique, « sans effort ».
Une issue par dépendance serait du bruit, et c'est ce que le projet veut éviter.

L'issue existante est mise à jour plutôt que dupliquée d'une semaine sur l'autre.

## Fichiers à créer ou modifier

- `.github/workflows/veille.yml`

## Critères de validation

- [ ] Une seule issue ouverte à la fois, mise à jour au passage suivant
- [ ] Le workflow est aussi lançable à la demande (`workflow_dispatch`)
- [ ] Aucun secret dans le workflow ; le jeton est celui que GitHub fournit
