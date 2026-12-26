# TASK-075 — Écran de la liste, conforme au tableau « Mes projets »

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-009 |
| Estimation | 4 h |
| Dépend de | TASK-073 |
| Créée le | 2026-12-26 |

## Description

La maquette existe : c'est le tableau « Mes projets » de
`design/maquettes/accueil-chef-de-projet.html`, qui a sa version sombre. La reprendre
plutôt que d'inventer une mise en forme, et comparer les deux thèmes côte à côte, comme
le CLAUDE.md l'exige.

La sémantique de couleur de `docs/04` s'applique : c'est le sens du chiffre qui décide,
jamais son signe. L'état vide est un texte qui explique, pas un tableau à zéro ligne.

## Fichiers à créer ou modifier

- `templates/portefeuille/liste.html.twig`
- `assets/styles/app.css`

## Critères de validation

- [ ] Conforme à la maquette dans les deux thèmes
- [ ] Les en-têtes de tri sont atteignables et actionnables au clavier
- [ ] État vide explicite, aucun tableau vide
- [ ] La colonne de dérive affiche « non calculable » là où elle l'est

## Scénarios d'acceptation couverts

Tri par dérive par défaut · Changement de tri · Aucun projet · Dérive non calculable
