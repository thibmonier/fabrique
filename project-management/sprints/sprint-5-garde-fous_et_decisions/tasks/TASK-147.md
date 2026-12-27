# TASK-147 — Seuil de non-régression de la pyramide des tests en intégration continue

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-146 |
| Créée le | 2026-12-27 |

## Description

Sans seuil, la répartition écrite dans `docs/05` devient fausse au premier sprint qui ajoute dix
tests d'intégration. Le contrôle compte les tests par type depuis leur répertoire et échoue si la
part des tests unitaires descend sous le seuil fixe par `TASK-146`.

Il ne vise pas les 70 % de la règle 07 : il interdit d'aller plus bas que l'état acte, ce qui est
la seule chose qu'un seuil puisse garantir honnêtement.

## Fichiers à créer ou modifier

- `scripts/ci/check-test-pyramid.php`
- `.github/workflows/ci.yml`

## Critères de validation

- [ ] Le contrôle compte les tests par type et affiche la répartition
- [ ] Il échoue si la part des unitaires passe sous le seuil
- [ ] Le seuil vient de `docs/05`, jamais d'une constante inventée
- [ ] Il tourne dans l'emploi `quality`

## Scénarios d'acceptation couverts

Aucun : tâche de processus
