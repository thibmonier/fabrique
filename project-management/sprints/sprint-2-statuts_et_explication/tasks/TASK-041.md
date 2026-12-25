# TASK-041 — Critères d'échéance non facturée et de reste à faire non actualisé

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 4 h |
| Dépend de | TASK-039 |
| Créée le | 2026-12-25 |

## Description

Les deux critères qui mesurent un retard : échéance dépassée sans facture (orange 5 jours,
rouge 15) et reste à faire non actualisé (orange 2 semaines, rouge 4).

Tous deux dépendent de la date courante. Elle est injectée, jamais lue dans le code de
calcul : un test qui dépend de l'horloge réelle est instable (règle 07).

## Fichiers à créer ou modifier

- `src/Pilotage/Criterion/UnbilledMilestoneCriterion.php`
- `src/Pilotage/Criterion/StaleRemainingWorkCriterion.php`

## Critères de validation

- [ ] Les tests de TASK-038 passent pour ces deux critères
- [ ] La date courante est un argument, pas un appel à `new DateTimeImmutable()`
- [ ] Un projet sans échéance ni reste à faire ne déclenche aucun de ces deux critères
