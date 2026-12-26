# TASK-125 — Tests des quatre cartes de la fiche, avant leur code

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-037 |
| Estimation | 3 h |
| Dépend de | TASK-111 |
| Créée le | 2026-12-26 |

## Description

Quatre cartes dans l'ordre validé, leurs sous-lignes, le cas non calculable et le coût
journalier qui reste indéductible. Rouge constaté : la fiche en porte six aujourd'hui.

## Fichiers à créer ou modifier

- `tests/Web/ProjectSheetCardsTest.php`

## Critères de validation

- [ ] La phase rouge est constatée, avec le nombre de cartes trouvé
- [ ] L'ordre des quatre cartes est vérifié
- [ ] Le cas non calculable ne porte aucune couleur de statut
- [ ] NFR-006 : aucun coût journalier déductible des quatre cartes

## Scénarios d'acceptation couverts

Quatre cartes, dans l'ordre validé · Les chiffres bruts restent lisibles · Avancement non calculable · Coût journalier masqué
