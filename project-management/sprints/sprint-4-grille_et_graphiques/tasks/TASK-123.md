# TASK-123 — Droits de l'accueil, prouvés par mutation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-023 |
| Estimation | 3 h |
| Dépend de | TASK-122 |
| Créée le | 2026-12-26 |

## Description

Un chef de projet ne voit ni les alertes, ni les actions, ni les totaux des projets d'un
autre. La preuve est une mutation : retirer la porte doit faire échouer le test. Un test de
droits qui reste vert quand on retire la porte ne protège rien.

## Fichiers à créer ou modifier

- `tests/Acces/HomeScopeTest.php`

## Critères de validation

- [ ] Mutation éprouvée et son résultat reporté
- [ ] Alertes, actions et indicateurs couverts tous les trois
- [ ] Parité écran / API vérifiée sur le périmètre
- [ ] Couverture de branches de `src/Acces` ≥ 85 %

## Scénarios d'acceptation couverts

Projets d'autres chefs de projet
