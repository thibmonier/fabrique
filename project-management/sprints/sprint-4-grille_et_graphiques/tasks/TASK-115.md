# TASK-115 — Les séries tiennent 3:1 en clair et en sombre

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-036 |
| Estimation | 3 h |
| Dépend de | TASK-114 |
| Créée le | 2026-12-26 |

## Description

NFR-016 exige 3:1 entre une série et le fond du graphique. L'audit UI du 26/12/2026 a
mesuré que les jetons `--chart-*` ne suivent pas le thème sombre : en sombre, la bordure
« absence » atteint 11,5:1 et passe devant « ferme » à 3,8:1, ce qui **inverse la
hiérarchie visuelle**. Les séries prennent leurs couleurs de `theme.css`, par thème.

## Fichiers à créer ou modifier

- `design/theme.css`
- `assets/styles/app.css`

## Critères de validation

- [ ] Chaque série mesure au moins 3:1 avec le fond, dans les deux thèmes
- [ ] La hiérarchie visuelle est la même en clair et en sombre
- [ ] Les contrastes sont mesurés dans le navigateur, jamais estimés

## Scénarios d'acceptation couverts

Lisible en thème sombre
