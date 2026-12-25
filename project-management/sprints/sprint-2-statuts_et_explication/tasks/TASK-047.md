# TASK-047 — Droits et parité écran / API du statut

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-007 |
| Estimation | 5 h |
| Dépend de | TASK-045, TASK-046 |
| Créée le | 2026-12-25 |

## Description

Le statut d'un projet est une donnée de pilotage : un chef de projet ne voit que ses projets,
le directeur les voit tous. La règle 5 veut la même décision pour l'écran et pour l'API.

Les droits se prouvent par mutation : neutraliser la porte doit faire échouer un test. Un
test de droits qui passe quand la porte est retirée ne protège rien.

## Fichiers à créer ou modifier

- `tests/Acces/StatusAccessTest.php`
- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [ ] Un projet non possédé renvoie 404, pas 403, écran comme API
- [ ] Chaque porte retirée fait échouer au moins un test, mutations consignées
- [ ] L'historique obéit aux mêmes droits que le statut courant
