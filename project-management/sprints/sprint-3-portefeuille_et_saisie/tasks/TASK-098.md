# TASK-098 — Ouvrir en thème clair par défaut

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-016 |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

Décision du Product Owner du 26/12/2026 : la spécification l'emporte, l'application
ouvre en clair même si le système est en sombre.

Le contrôleur livré au sprint 2 fait l'inverse : sans préférence enregistrée, `connect()`
retombe sur `prefersDark()`. Retirer ce repli — une ligne — et avec lui la méthode
`prefersDark()`, qui n'aura plus d'appelant. Laisser du code mort serait un faux témoin
sur l'intention.

Les deux autres scénarios sont **déjà satisfaits** et n'appellent aucun code : le choix
est conservé dans `localStorage`, et une préférence corrompue retombe en clair parce que
`stored()` valide la valeur lue.

## Fichiers à créer ou modifier

- `assets/controllers/theme_controller.js`

## Critères de validation

- [ ] Sans préférence enregistrée, l'application ouvre en clair
- [ ] `prefersDark()` est supprimée, pas seulement contournée
- [ ] Le choix enregistré reste respecté

## Scénarios d'acceptation couverts

Thème clair par défaut · Passage au thème sombre · Choix conservé · Préférence illisible
