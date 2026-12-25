# TASK-053 — Droits sur le rapport d'anomalies

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-004 |
| Estimation | 3 h |
| Dépend de | TASK-051, TASK-052 |
| Créée le | 2026-12-25 |

## Description

Un rapport d'import nomme des collaborateurs et des projets : il obéit aux mêmes droits que
les données qu'il décrit. L'import lui-même est réservé au directeur depuis `US-008`.

Preuve par mutation, écran et API comparés sur les mêmes opérations.

## Fichiers à créer ou modifier

- `tests/Acces/ImportReportAccessTest.php`
- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [ ] Écran et API refusent et acceptent les mêmes acteurs
- [ ] Chaque porte retirée fait échouer un test, mutations consignées
- [ ] Aucun coût journalier ne transparaît dans un rapport lu par un chef de projet
