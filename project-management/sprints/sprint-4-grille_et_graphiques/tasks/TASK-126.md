# TASK-126 — Facturé et avancement, dans le service de la fiche et dans l'API

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-035 |
| Estimation | 4 h |
| Dépend de | TASK-125 |
| Créée le | 2026-12-26 |

## Description

L'avancement est le consommé rapporté à l'atterrissage (`docs/02`) ; le facturé vient de
l'échéancier livré par US-012. Les deux grandeurs rejoignent le service de la fiche **et**
`GET /api/projets/{id}`, sinon la parité écran / API tombe et le contrat OpenAPI diverge.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/ProjectIndicatorsService.php`
- `src/Web/Api/Contract/OperationCatalog.php`
- `src/Pilotage/Progress.php`
- `tests/Pilotage/ProgressTest.php`

## Critères de validation

- [x] L'avancement est calculé dans `src/Pilotage`, test avant code
- [x] Non calculable quand l'atterrissage ne l'est pas, avec son motif
- [x] Exposé par l'API et décrit dans OpenAPI
- [x] Le facturé appelle le service de US-012, il ne le recopie pas

## Scénarios d'acceptation couverts

Le facturé rapporté au contrat · Avancement non calculable
