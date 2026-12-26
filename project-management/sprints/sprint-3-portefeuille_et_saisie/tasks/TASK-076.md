# TASK-076 — Les entrées de menu de la coquille

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-009 |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

`templates/_shell.html.twig` est écrit par trois stories de ce sprint. Une seule tâche
y touche, pour éviter le conflit add/add subi à la fusion de la PR #2.

Trois entrées à ajouter, avec leur icône du jeu Lucide déjà importé (ADR-10, jamais de
tracé écrit à la main) : Projets, Échéancier, Staffing. L'entrée active porte
`aria-current`.

## Fichiers à créer ou modifier

- `templates/_shell.html.twig`

## Critères de validation

- [ ] Les trois entrées pointent vers des écrans qui existeront à la fin du sprint
- [ ] Chaque entrée porte une icône importée, pas un tracé écrit à la main
- [ ] L'entrée active porte l'attribut aria-current

## Scénarios d'acceptation couverts

Tri par dérive par défaut (accès à l'écran) · États de l'échéancier · Huit semaines de staffing
