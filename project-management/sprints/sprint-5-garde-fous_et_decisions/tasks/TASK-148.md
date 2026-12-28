# TASK-148 — Amender US-006 et supprimer le markTestSkipped de ChannelParityTest

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 8 de la rétrospective, arbitrée par le Product Owner : amender plutot que livrer la route.
`US-006` est comptée livrée alors que le détail de calcul n'existe qu'a l'écran, et
`ChannelParityTest` porte un `markTestSkipped` qui le dit sans que personne le lise.

La story dira ce qui est réellement livré, et le test ignoré disparaît : un test ignoré est une
dette invisible, et c'est la troisième fois qu'il traverse une clôture de sprint.

## Fichiers à créer ou modifier

- `project-management/backlog/user-stories/US-006-marges-vendue-et-a-terminaison.md`
- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [ ] US-006 dit que le détail est livré à l'écran, pas par l'API, avec la date de l'amendement
- [ ] Le `markTestSkipped` est supprimé, pas commenté
- [ ] La suite reste verte et ne compte plus de test ignoré pour cette raison
- [ ] `docs/openapi.yaml` n'annonce pas la route absente

## Scénarios d'acceptation couverts

Aucun : tâche de processus
