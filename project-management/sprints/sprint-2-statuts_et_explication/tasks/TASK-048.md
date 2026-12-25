# TASK-048 — Tests de correspondance d'identifiants et d'anomalies

| | |
| --- | --- |
| Type | `[TEST]` Tests |
| User story | US-004 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

Les règles de rapprochement avant le code. Un temps saisi sur un projet inconnu, un
collaborateur absent du référentiel, un identifiant dont la casse ou les espaces diffèrent :
chaque cas a une issue décidée, pas improvisée.

La question se pose dès maintenant parce que `US-003` a livré l'import de trois fichiers sur
les treize de `docs/03` : les suivants multiplient les occasions de ne pas se correspondre.

## Fichiers à créer ou modifier

- `tests/Integration/IdentifierMatchingTest.php`
- `tests/Integration/ImportFindingTest.php`

## Critères de validation

- [ ] Un cas de test par type d'anomalie décrit dans `docs/03`
- [ ] Les tests échouent avant le code, et l'échec est constaté
- [ ] Un fichier entièrement rejeté et un fichier partiellement accepté sont tous deux couverts
