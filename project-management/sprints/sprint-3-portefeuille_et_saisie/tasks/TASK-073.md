# TASK-073 — Vue de liste des projets, triée par dérive

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-009 |
| Estimation | 4 h |
| Dépend de | TASK-072 |
| Créée le | 2026-12-26 |

## Description

La vue qui assemble, pour chaque projet du périmètre, sa santé, sa dérive, sa marge et
son prochain jalon. Elle appelle les règles existantes de `src/Pilotage` : aucune formule
n'est réécrite ici (règle DRY, et le CLAUDE.md : une règle vit à un seul endroit).

Le tri par défaut est la dérive décroissante. Le tri choisi se conserve pendant la
navigation, ce qui demande de le porter dans l'URL plutôt que dans une session : une URL
triée reste partageable et le bouton Précédent fonctionne.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/ProjectListView.php`
- `src/Web/Portfolio/ProjectListRepository.php`

## Critères de validation

- [ ] Aucune formule dupliquée depuis `src/Pilotage`
- [ ] Tri par dérive décroissante par défaut, et par prochain jalon au choix
- [ ] Le tri voyage dans l'URL, pas dans la session
- [ ] Une dérive non calculable n'est pas triée comme un zéro

## Scénarios d'acceptation couverts

Tri par dérive par défaut · Changement de tri · Dérive non calculable
