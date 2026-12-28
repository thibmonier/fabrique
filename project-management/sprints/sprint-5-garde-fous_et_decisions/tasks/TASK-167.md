# TASK-167 — Le détail du calcul entre au contrat OpenAPI

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | US-006 |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-28 |

## Description

`API-01` de `docs/01-specification-prototype.md` exige de « rendre par l'API toute action possible à
l'écran », et qu'« un test échoue si une action n'a pas d'opération ». Le détail du calcul existe à
l'écran depuis le sprint 2 ; il n'existe pas par l'API, et `docs/openapi.yaml` ne contient aujourd'hui
aucune mention de `calculs`.

Le Product Owner avait arbitré le 27/12/2026 d'amender `US-006` plutôt que de livrer la route. La
contradiction avec `API-01` lui a été signalée le 28/12/2026, et **il a tranché dans l'autre sens :
la route est livrée**. `API-01` reste donc inchangée, et c'est le contrat qui doit décrire
l'opération avant que le code n'existe — règle 3 du projet, la spécification d'abord.

Cette tâche n'écrit aucun code : elle décrit l'opération `GET /api/projets/{id}/calculs/{indicateur}`
dans le contrat, avec son schéma de réponse, ses codes d'erreur au format RFC 9457 et ses droits. Le
détail doit porter la formule, ses termes et son résultat, comme l'écran les montre, **et masquer le
coût journalier au chef de projet**, comme le scénario « Un chef de projet n'accède pas au coût
journalier » l'exige déjà à l'écran.

## Fichiers à créer ou modifier

- `docs/openapi.yaml`
- `project-management/backlog/user-stories/US-006-marges-vendue-et-a-terminaison.md`

## Critères de validation

- [ ] `docs/openapi.yaml` décrit l'opération, son schéma de réponse et ses erreurs
- [ ] Le contrat dit explicitement que le coût journalier est masqué au chef de projet
- [ ] La fiche `US-006` ne dit plus que la route n'est pas prévue, et date les deux arbitrages
- [ ] `docs/01` n'est pas modifié : `API-01` tient

## Scénarios d'acceptation couverts

- Détail du calcul
- Un chef de projet n'accède pas au coût journalier
