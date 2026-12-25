# TASK-038 — Tests des six critères de statut contre le jeu de référence

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-007 |
| Estimation | 5 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

Les six critères de `docs/02` avant le code, comme l'impose le CLAUDE.md du projet pour
toute règle de calcul. Aujourd'hui seule la dérive décide du statut : les cinq autres
critères n'ont aucun test, donc rien ne dit qu'ils manquent.

Un cas par critère et par seuil, aux deux bornes, plus les cas où le critère ne peut pas
être évalué faute de données. La phase rouge doit être observée, pas supposée.

## Fichiers à créer ou modifier

- `tests/Pilotage/StatusCriteriaTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Un test par critère et par borne, orange et rouge
- [ ] Les tests échouent avant le code, et l'échec est constaté
- [ ] Chaque attendu vient de `data/resultats_attendus.json`, aucun chiffre écrit dans le test
