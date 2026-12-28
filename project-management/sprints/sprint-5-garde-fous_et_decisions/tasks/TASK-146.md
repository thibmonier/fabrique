# TASK-146 — docs/05 : la répartition réelle de la pyramide des tests et sa raison

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 7 de la rétrospective, et action 2 non faite du sprint 3 : trois sprints sans trancher.
La règle 07 vise environ 70 % de tests unitaires ; la réalité est 26,7 % d'unitaires, 64,6 %
d'intégration et 8,8 % de bout en bout.

L'écart a une raison défendable : les droits se prouvent à la frontière HTTP, et un test unitaire
de voter ne prouve pas qu'une route est protégée. `docs/05` doit l'écrire, avec la date, au lieu de
laisser la règle 07 et la réalité se contredire en silence.

## Fichiers à créer ou modifier

- `docs/05-architecture.md`

## Critères de validation

- [ ] La répartition réelle est écrite, avec ses trois chiffres et la commande qui les produit
- [ ] La raison de l'écart est écrite, pas sous-entendue
- [ ] Un seuil de non-régression est fixe
- [ ] `grep pyramide docs/05-architecture.md` répond

## Scénarios d'acceptation couverts

Aucun : tâche de processus
