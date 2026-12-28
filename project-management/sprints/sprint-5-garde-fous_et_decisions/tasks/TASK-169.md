# TASK-169 — La parité écran/API du détail redevient vérifiable

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-006 |
| Estimation | 1 h |
| Dépend de | TASK-168 |
| Créée le | 2026-12-28 |

## Description

`ChannelParityTest` portait, depuis le sprint 2, une opération de plus que les trois qu'il vérifie :
le détail du calcul, déclaré avec la tâche censée le livrer et **rapporté comme ignoré**. Un test
ignoré ne vaut pas un test : `API-01` demande qu'un test **échoue** quand une action n'a pas
d'opération, et celui-ci ne faisait que signaler.

`TASK-148` l'a supprimé, sur l'arbitrage du 27/12/2026. Le Product Owner est revenu dessus le
28/12/2026 : la route est livrée, donc l'opération revient dans la liste — cette fois **sans
mécanisme d'ignorance**. Le jour où une route de la liste disparaît, le test échoue.

Cette tâche ajoute aussi le test qui manquait et que `TASK-148` a mis au jour : la marge vendue
n'était comparée entre l'écran et l'API par aucun test.

## Fichiers à créer ou modifier

- `tests/Acces/ChannelParityTest.php`
- `tests/Acces/CalculationDetailAccessTest.php`

## Critères de validation

- [ ] L'opération du détail du calcul est dans la liste, sans `markTestSkipped`
- [ ] Le test échoue si la route est retirée, **vu rouge** avant d'être remis au vert
- [ ] La marge vendue est comparée entre l'écran et l'API
- [ ] La marge perdue est vérifiée contre l'oracle **sur l'API**, seul accès : `US-006` dit
      qu'elle n'est pas affichée sur la fiche projet, donc aucune parité n'est possible
- [ ] Le masquage du coût journalier est vérifié sur les deux accès, pas seulement à l'écran
- [ ] La suite complète reste verte

## Scénarios d'acceptation couverts

- Détail du calcul
- Un chef de projet n'accède pas au coût journalier
- Projet d'un autre chef de projet
- Marge perdue sur un projet en dérive
