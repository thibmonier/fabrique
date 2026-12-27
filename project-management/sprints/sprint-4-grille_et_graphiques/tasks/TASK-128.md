# TASK-128 — Parité écran / API des quatre grandeurs

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-035 |
| Estimation | 2 h |
| Dépend de | TASK-127 |
| Créée le | 2026-12-26 |

## Description

`ChannelParityTest` étendu aux quatre cartes : l'écran et l'API disent le même chiffre, et
le masquage du coût journalier s'applique des deux côtés.

## Fichiers à créer ou modifier

- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [x] Les quatre grandeurs comparées écran / API
- [x] Le masquage s'applique à l'identique sur les deux canaux
- [x] Le contrat OpenAPI régénéré et commité, sinon la CI échoue

## Scénarios d'acceptation couverts

Coût journalier masqué · Le facturé rapporté au contrat
