# TASK-145 — Remplacer architecture/api.md par un renvoi à docs/openapi.yaml

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 0,5 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 6 de la rétrospective, arbitrée par le Product Owner. `project-management/architecture/api.md`
porte 27 lignes pour 14 opérations réelles et n'a pas été modifié depuis le 24/12/2026 : une
documentation fausse est pire qu'une documentation absente.

`docs/openapi.yaml` est déjà la source, et `check-openapi-contract.sh` la vérifie en CI contre les
routes réelles. Le fichier devient un renvoi d'une ligne vers elle.

## Fichiers à créer ou modifier

- `project-management/architecture/api.md`

## Critères de validation

- [ ] Le fichier ne porte plus de liste de routes
- [ ] Il renvoie à `docs/openapi.yaml` et au contrôle qui la vérifie
- [ ] Aucun autre document ne pointe vers l'ancienne liste
- [ ] La date du remplacement est inscrite

## Scénarios d'acceptation couverts

Aucun : tâche de processus
