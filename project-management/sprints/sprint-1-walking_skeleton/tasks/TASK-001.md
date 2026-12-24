# TASK-001 — Image Docker FrankenPHP avec PHP 8.6

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 4 h |
| Dépend de | Aucune |

## Description

Construire l'image et **vérifier quelles extensions PHP 8.6 sont réellement disponibles sous FrankenPHP** (CT-02). Consigner celles qui manquent.

## Fichiers à créer ou modifier

- `Dockerfile`
- `compose.yaml`

## Critères de validation

- [ ] L'image se construit
- [ ] `php -m` liste les extensions requises par Doctrine et API Platform
- [ ] Les manques sont consignés dans le README
