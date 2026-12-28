# TASK-130 — Écrire CHANGELOG.md au format Keep a Changelog, sprints 1 à 4

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 1 de la rétrospective du sprint 4, et action 1 non faite du sprint 3 : trois sprints de
retard pour trente minutes de travail. Le fichier se construit depuis `git log`, une section par
sprint livré, plus une section `Unreleased` pour le sprint en cours. La règle 10 l'exige depuis le
début du projet.

Les versions ne sont pas des numéros de release : le prototype n'en a pas encore. Une section par
sprint, datée du jour de sa clôture, suffit et dit la vérité.

## Fichiers à créer ou modifier

- `CHANGELOG.md`

## Critères de validation

- [ ] Le fichier existe à la racine, au format Keep a Changelog
- [ ] Une section par sprint livré (1 à 4), datée de sa clôture réelle
- [ ] Une section `Unreleased` ouverte pour le sprint 5
- [ ] Les entrées viennent de `git log`, pas de la mémoire

## Scénarios d'acceptation couverts

Aucun : tâche de processus
