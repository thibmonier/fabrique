# TASK-091 — Droits de l'échéancier, prouvés par mutation

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-012 |
| Estimation | 2 h |
| Dépend de | TASK-089 |
| Créée le | 2026-12-26 |

## Description

L'échéancier porte des montants facturés : c'est de l'information financière, et le
droit qui la garde doit être distinguable de « simplement connecté ». La mutation M6b a
montré ce que coûte l'inverse.

## Fichiers à créer ou modifier

- `tests/Acces/BillingScheduleAccessTest.php`

## Critères de validation

- [ ] Un test par profil, écran et API
- [ ] Mutation : dégrader la porte fait échouer au moins un test, et c'est constaté
- [ ] Aucun montant ne fuit par un décompte ou un total

## Scénarios d'acceptation couverts

États de l'échéancier
