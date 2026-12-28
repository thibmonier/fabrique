# TASK-168 — La route de détail du calcul, droits compris

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-006 |
| Estimation | 3 h |
| Dépend de | TASK-167 |
| Créée le | 2026-12-28 |

## Description

Livrer `GET /api/projets/{id}/calculs/{indicateur}` telle que `TASK-167` la décrit au contrat, en
ressource API Platform. L'opération ne recalcule rien pour elle-même : elle appelle la règle de
calcul là où elle vit déjà, dans `src/Pilotage`, comme l'écran le fait. C'est la règle du projet —
une règle de calcul vit à un seul endroit, et écrans, API et exports l'appellent.

Les droits sont vérifiés côté serveur, à l'identique de l'écran : un chef de projet n'accède qu'à ses
projets, et le coût journalier lui reste masqué dans le détail. Un indicateur inconnu et un projet
inexistant répondent en RFC 9457, message en français.

Cette tâche existe parce que le Product Owner est revenu le 28/12/2026 sur son arbitrage du 27/12 :
`API-01` l'emporte, et le détail du calcul doit exister par l'API.

## Fichiers à créer ou modifier

- `src/Pilotage/ApiResource/CalculationDetail.php`
- `src/Pilotage/ApiResource/CalculationDetailProvider.php`
- `src/Acces/Security/PermissionVoter.php`

## Critères de validation

- [ ] La route répond, et son schéma est celui du contrat
- [ ] Aucune arithmétique dans la ressource : elle appelle `src/Pilotage`
- [ ] Le coût journalier est absent de la réponse pour un chef de projet
- [ ] Un chef de projet reçoit 404 ou 403 sur le projet d'un autre, comme à l'écran
- [ ] Un indicateur inconnu répond en `application/problem+json`, message en français
- [ ] `phpstan`, `deptrac` et `php-cs-fixer` restent verts
- [ ] `scripts/ci/check-openapi-contract.sh` reste vert

## Scénarios d'acceptation couverts

- Détail du calcul
- Un chef de projet n'accède pas au coût journalier
- Projet d'un autre chef de projet
