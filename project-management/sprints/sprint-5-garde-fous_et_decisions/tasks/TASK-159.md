# TASK-159 — Un changement purement documentaire n'execute pas la suite de tests

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | US-038 |
| Estimation | 3 h |
| Dépend de | TASK-158 |
| Créée le | 2026-12-27 |

## Description

L'emploi `quality` conserve ses contrôles de documents (couverture des scénarios, maquettes,
contrat OpenAPI) mais saute la suite de tests, les migrations et le navigateur quand le changement
ne touche que des chemins documentaires.

Le classement doit être strict dans le bon sens : au moindre doute, la suite tourne. Un faux
positif coûte quatre minutes ; un faux négatif laisse passer du code non teste.

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Un changement limité à `docs/`, `project-management/` ou `*.md` saute la suite
- [ ] Tout changement touchant `src/`, `tests/`, `templates/`, `assets/` ou la configuration l'exécute
- [ ] Les contrôles de documents tournent dans les deux cas
- [ ] Le classement est visible dans le journal de l'exécution
- [ ] Un changement mixte exécute la suite complète
- [ ] Un changement de maquette seule est traité comme documentaire, et le document le dit

## Scénarios d'acceptation couverts

Un changement de documentation seule ; Un changement de maquette seule ; Un changement mixte ; La détection de périmètre se trompe
