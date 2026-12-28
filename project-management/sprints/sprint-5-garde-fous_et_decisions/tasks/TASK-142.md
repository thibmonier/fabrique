# TASK-142 — Panther : hauteurs et espacements extraits de la maquette, comparés à l'écran

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | *transverse* |
| Estimation | 3 h |
| Dépend de | TASK-141 |
| Créée le | 2026-12-27 |

## Description

Le cœur de l'action 5, et la condition posee par la rétrospective : « comparer à la maquette »
devient une mesure, non un jugement a posteriori. Le test ouvre la maquette rendue et l'écran dans
le même navigateur, relève sur les deux les hauteurs et les espacements des régions, et échoue si
l'écart dépasse une tolérance.

Les trois valeurs du sprint 4 servent de référence : 18 px entre les sections de la fiche, 139 px
pour un indicateur, 452 px pour une carte de l'accueil. Elles ne sont pas codées en dur : elles
sont lues dans la maquette, qui reste la source.

## Fichiers à créer ou modifier

- `tests/Panther/MockupFidelityTest.php`

## Critères de validation

- [ ] Le test relève les valeurs sur la maquette, jamais des constantes écrites à la main
- [ ] Il compare l'écran à la maquette en clair et en sombre
- [ ] La tolérance est explicite et justifiée dans le test
- [ ] Il nomme l'écran, la région et les deux valeurs quand il échoue

## Scénarios d'acceptation couverts

Aucun : tâche de processus
