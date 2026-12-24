# TASK-003 — Squelette Symfony 8.2 et API Platform 5, date de référence réglable

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-001 |
| Estimation | 3 h |
| Dépend de | TASK-002 |

## Description

Installer le socle, exposer la date de référence comme paramètre (18 janvier 2027 pour le jeu fictif), pas comme une constante.

## Fichiers à créer ou modifier

- `composer.json`
- `config/services.yaml`
- `src/Kernel.php`

## Critères de validation

- [ ] La page de santé répond
- [ ] La date de référence se change sans toucher au code
- [ ] API Platform expose son point d'entrée
