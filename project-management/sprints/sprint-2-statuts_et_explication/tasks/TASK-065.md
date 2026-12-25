# TASK-065 — Test du relevé sur un échantillon figé

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-002 |
| Estimation | 1 h |
| Dépend de | TASK-062 |
| Créée le | 2026-12-25 |

## Description

Un script de veille qui échoue en silence ne se remarque qu'au premier incident. Un
échantillon figé permet de vérifier l'analyse sans dépendre du réseau ni du jour.

## Fichiers à créer ou modifier

- `tests/Veille/AnalyseTest.php`
- `tests/fixtures/veille/`

## Critères de validation

- [ ] L'analyse est vérifiée sur un relevé figé, sans accès réseau
- [ ] Un avis critique dans l'échantillon remonte bien en tête
- [ ] Un relevé vide ne fait pas échouer le script
