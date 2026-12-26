# TASK-078 — Documenter l'état vide et la dérive non calculable

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | US-009 |
| Estimation | 1 h |
| Dépend de | TASK-075 |
| Créée le | 2026-12-26 |

## Description

`docs/04` décrit le cadre commun et la sémantique de couleur, mais pas l'état vide ni
la façon dont une valeur non calculable s'affiche dans un tableau. La fiche projet a
tranché le cas isolé ; la liste en fait une colonne.

La règle 03 : la spécification d'abord. Ici elle suit le code d'un cheveu, parce que
l'écran a révélé le besoin — à dire plutôt qu'à masquer.

## Fichiers à créer ou modifier

- `docs/04-design-system.md`

## Critères de validation

- [ ] L'état vide est spécifié : un texte qui explique, jamais un tableau vide
- [ ] « Non calculable » dans un tableau est spécifié, avec sa couleur

## Scénarios d'acceptation couverts

Aucun projet · Dérive non calculable
