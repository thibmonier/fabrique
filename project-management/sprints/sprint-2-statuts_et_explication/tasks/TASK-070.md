# TASK-070 — Mutations prouvant le masquage du détail

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-006 |
| Estimation | 2 h |
| Dépend de | TASK-069 |
| Créée le | 2026-12-25 |

## Description

Un masquage se prouve en le retirant. Si neutraliser le masqueur laisse les tests verts, le
masquage n'est pas testé — c'est l'erreur que le sprint 1 a évitée par six mutations
successives.

## Fichiers à créer ou modifier

- `tests/Acces/MarginDetailMaskingTest.php`

## Critères de validation

- [ ] Retirer le masqueur fait échouer au moins un test
- [ ] Les mutations appliquées et restaurées sont consignées
- [ ] Le code de production est restauré, zéro mutation résiduelle
