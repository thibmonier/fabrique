# TASK-074 — Ressource API de la liste, et son contrat

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-009 |
| Estimation | 3 h |
| Dépend de | TASK-073 |
| Créée le | 2026-12-26 |

## Description

`GET /api/projets` rend la même liste que l'écran, dans le même ordre, avec le même
périmètre. C'est le contrat de parité que `US-008` a posé et que `ChannelParityTest`
éprouve : l'étendre à la liste, pas écrire une seconde vérité.

La ressource est décrite dans le contrat OpenAPI. Le garde-fou de CI ajouté par
`TASK-071` échouera tant que `docs/openapi.yaml` n'aura pas été régénéré : c'est l'objet
de `TASK-101`, en fin de sprint.

## Fichiers à créer ou modifier

- `src/Web/Api/ProjectListResource.php`
- `tests/Web/ChannelParityTest.php`

## Critères de validation

- [ ] La liste de l'API et celle de l'écran portent les mêmes projets, dans le même ordre
- [ ] `ChannelParityTest` couvre la liste
- [ ] Les erreurs suivent la RFC 9457, comme le reste de l'API

## Scénarios d'acceptation couverts

Tri par dérive par défaut · Le directeur voit les douze projets · Changement de tri
