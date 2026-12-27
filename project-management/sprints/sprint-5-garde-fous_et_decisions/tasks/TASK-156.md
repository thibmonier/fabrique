# TASK-156 — Le lot validé côté serveur, à l'écran, à l'API et à l'import

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | *transverse* |
| Estimation | 2 h |
| Dépend de | TASK-155 |
| Créée le | 2026-12-27 |

## Description

La règle 5 du projet : les droits et les validations se vérifient côté serveur, à l'identique pour
l'écran, l'API et les exports. Le lot rejoint cette règle : une valeur hors liste est refusée aux
trois entrées, avec le même message.

L'import est la voie la plus exposée : c'est par elle qu'un fichier de production ferait entrer
cent lots mal orthographiés d'un coup.

## Fichiers à créer ou modifier

- `src/Projet/Lot.php`
- `src/Web/Portfolio/RemainingWorkController.php`
- `src/Integration/ImportValidator.php`

## Critères de validation

- [ ] Une valeur hors liste est refusée à l'écran, à l'API et à l'import
- [ ] Le message est le même aux trois entrées, en français
- [ ] Aucune écriture n'a lieu quand la valeur est refusée
- [ ] Les lots déjà enregistrés restent lisibles

## Scénarios d'acceptation couverts

Aucun : tâche de processus
