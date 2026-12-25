# TASK-071 — La CI échoue si le contrat OpenAPI diverge du code

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | aucune (tâche transverse) |
| Estimation | 3 h |
| Dépend de | TASK-056 |
| Créée le | 2026-12-25 |

## Description

`var/openapi.yaml` est généré en CI puis ignoré : « décrite dans OpenAPI » reste une intention
que rien ne vérifie, exactement comme « parité écran / API » l'était avant `US-008`.

Un contrat de référence est commité ; la CI régénère et compare. Toute divergence non
commitée fait échouer l'étape, avec le diff lisible dans la sortie.

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`
- `docs/openapi.yaml`
- `docs/05-architecture.md`

## Critères de validation

- [ ] Une divergence non commitée fait échouer la CI
- [ ] La sortie montre le diff, pas seulement un code de retour
- [ ] `docs/05` dit que le contrat est commité et vérifié
- [ ] L'étape tourne dans Docker, comme le reste de la CI
