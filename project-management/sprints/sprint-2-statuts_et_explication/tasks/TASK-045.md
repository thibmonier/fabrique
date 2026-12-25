# TASK-045 — Enregistrement du statut à chaque calcul

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-007 |
| Estimation | 3 h |
| Dépend de | TASK-043, TASK-044 |
| Créée le | 2026-12-25 |

## Description

Le statut est enregistré quand il change, pas à chaque lecture : une fiche projet consultée
vingt fois ne doit pas produire vingt lignes identiques.

L'écriture passe par l'interface d'écriture du module Suivi, jamais par un `INSERT` depuis
Pilotage, qui reste du PHP pur sans base.

## Fichiers à créer ou modifier

- `src/Suivi/Status/StatusHistoryWriter.php`
- `src/Web/Portfolio/`

## Critères de validation

- [ ] Un statut inchangé n'ajoute aucune ligne
- [ ] Un changement de statut enregistre la date, l'ancien et le nouveau, et les motifs
- [ ] Deptrac : aucune dépendance de `Pilotage` vers `Suivi` ni vers Doctrine
