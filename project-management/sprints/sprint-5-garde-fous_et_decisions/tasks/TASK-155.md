# TASK-155 — docs/03 : la liste fermée des lots ; docs/04 : l'écart U-01 clos et date

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Bloquant 5 du sprint 4, ouvert depuis le sprint 3, arbitré par le Product Owner le 27/12/2026 :
le lot devient une liste fermée. « Recete » est aujourd'hui accepté et fait passer la dérive de
+12,3 % à +15,5 % sans qu'aucun message ne le signale. C'est la **dérive** que les audits
mesurent, pas la marge : `audit-ux.md` du sprint 4 écrit « la dérive passe de +12,3 % à
+15,5 % ».

`docs/03` porte la liste des valeurs admises ; `docs/04` clôt l'écart U-01 qui y est consigné
depuis le sprint 3, avec sa date — la rétrospective reproche justement à cet écart de servir
d'alibi faute d'échéance.

## Fichiers à créer ou modifier

- `docs/03-donnees.md`
- `docs/04-design-system.md`

## Critères de validation

- [ ] La liste des lots admis est écrite dans `docs/03`
- [ ] Le comportement attendu en cas de valeur inconnue est dit : refus, message, aucune écriture
- [ ] L'écart U-01 de `docs/04` est clos et date
- [ ] Écrites avant le code, comme l'exige la règle 3

## Scénarios d'acceptation couverts

Aucun : tâche de processus
