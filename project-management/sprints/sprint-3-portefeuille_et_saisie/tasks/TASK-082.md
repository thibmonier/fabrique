# TASK-082 — Signaler un conflit de saisie concurrente

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-011 |
| Estimation | 3 h |
| Dépend de | TASK-080 |
| Créée le | 2026-12-26 |

## Description

Deux saisies sur le même lot et la même date visent la même clé primaire. Le critère
demande qu'un conflit soit **signalé** et qu'aucune valeur ne soit écrasée en silence.

`US-003` a résolu le problème symétrique pour les imports rejouables, avec
`INSERT … ON CONFLICT … DO UPDATE … RETURNING (xmax = 0)`. Ici l'attendu est l'inverse :
ne pas absorber le conflit, le remonter. Réutiliser le mécanisme en changeant l'issue,
plutôt qu'en écrire un second.

## Fichiers à créer ou modifier

- `src/Projet/RemainingWork/RemainingWorkWriter.php`
- `tests/Integration/RemainingWorkTest.php`

## Critères de validation

- [ ] Le conflit est signalé à l'utilisateur, en français
- [ ] Aucune valeur écrasée : le test le prouve en relisant la ligne
- [ ] Le test reproduit deux écritures sur la même clé, pas deux appels successifs

## Scénarios d'acceptation couverts

Saisie concurrente
