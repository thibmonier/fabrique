# TASK-004 — Vérifier Xdebug pour PHP 8.6 et arrêter la stratégie de couverture

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 3 h |
| Dépend de | TASK-001 |

## Description

La couverture de branches exige Xdebug avec `pathCoverage`. Au 8 septembre 2026, seule une préversion existe pour PHP 8.6 (R-16, CT-16). **Vérifier, puis documenter le repli sur la couverture de lignes si nécessaire.**

## Fichiers à créer ou modifier

- `phpunit.xml.dist`
- `docs/05-architecture.md`

## Critères de validation

- [ ] La disponibilité d'Xdebug 8.6 est tranchée par un fait, pas une hypothèse
- [ ] `pathCoverage` est activé ou le repli est écrit
- [ ] pcov n'est pas utilisé sous FrankenPHP (CT-15)
