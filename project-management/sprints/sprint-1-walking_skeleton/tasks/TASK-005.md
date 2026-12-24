# TASK-005 — Intégration continue : style, analyse statique, couverture, OpenAPI

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 4 h |
| Dépend de | TASK-003, TASK-004 |

## Description

PER-CS 3.0, PHPStan au niveau maximal **sans liste d'erreurs tolérées**, couverture collectée **hors de FrankenPHP par le SAPI CLI**, génération du contrat OpenAPI.

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`
- `phpstan.neon`
- `.php-cs-fixer.dist.php`

## Critères de validation

- [ ] Une branche conforme passe
- [ ] Une violation de style fait échouer
- [ ] Une liste d'erreurs tolérées fait échouer
- [ ] Le contrat OpenAPI est publié comme artefact
