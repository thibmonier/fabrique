# TASK-093 — Vue du staffing : ferme, provisoire, besoin non couvert

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-013 |
| Estimation | 4 h |
| Dépend de | TASK-092 |
| Créée le | 2026-12-26 |

## Description

Les tables existent : `affectations` porte un `statut` qui distingue le ferme du
provisoire, `besoins` porte le besoin par profil et par semaine, `absences` les jours
d'absence. Rien à créer.

Le besoin non couvert est une soustraction entre `besoins` et `affectations` : c'est une
règle de calcul, donc elle vit dans `src/Pilotage`, en PHP pur, et l'écran l'appelle.

## Fichiers à créer ou modifier

- `src/Pilotage/Staffing.php`
- `src/Web/Portfolio/StaffingView.php`

## Critères de validation

- [ ] Huit semaines à partir de la date de référence
- [ ] Ferme et provisoire distingués
- [ ] Le calcul du besoin non couvert vit dans `src/Pilotage`, sans base ni framework
- [ ] Deptrac reste à zéro violation

## Scénarios d'acceptation couverts

Huit semaines de staffing · Besoin entièrement couvert · Aucune affectation
