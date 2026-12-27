# TASK-143 — Preuve rouge : UI-B1 et UI-M1 réintroduits rendent la mesure rouge

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-142 |
| Créée le | 2026-12-27 |

## Description

Le critère mesurable de l'action 5, et le troisième des cinq bloquants à devenir rouge. On retire
le correctif d'espacement de `878a40f`, on constate que la mesure devient rouge en nommant les
0 px ; on remet. Puis on ramène une carte de l'accueil à 309 px, on constate le rouge, on remet.

Sans ces deux preuves, le test de fidélité est un test qui passe, ce qui ne dit rien : le
`LayoutCompositionTest` du sprint 4 passait aussi, et il a laissé passer UI-B1.

## Fichiers à créer ou modifier

- `project-management/sprints/sprint-5-garde-fous_et_decisions/daily-notes/`

## Critères de validation

- [ ] UI-B1 réintroduit rend le test rouge, sortie à l'appui
- [ ] UI-M1 réintroduit rend le test rouge
- [ ] Les deux états d'origine sont rétablis et la suite redevient verte
- [ ] Les deux preuves sont notées dans les notes du sprint

## Scénarios d'acceptation couverts

Aucun : tâche de processus
