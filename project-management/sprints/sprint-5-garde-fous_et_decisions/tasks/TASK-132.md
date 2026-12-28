# TASK-132 — Index (projet_id, date_prévue) sur échéances : migration

| | |
| --- | --- |
| Type | `[DB] Base de donnees` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 2 de la rétrospective, et action 4 non faite du sprint 3. L'échéancier lit les échéances
d'un projet triées par date prévue : sans index, PostgreSQL balaye la table et trie en mémoire.
Même forme que l'index pose sur `temps` le 25/12/2026 (`Version20261225000001`).

Le volume du prototype ne rend pas le défaut visible, et c'est précisément pourquoi il faut poser
l'index maintenant : une fois les donnees réelles chargées, la migration devient une opération de
maintenance au lieu d'une ligne.

## Fichiers à créer ou modifier

- `src/Migrations/Version2026xxxx000001.php`

## Critères de validation

- [ ] La migration crée l'index `(projet_id, date_prevue)` sur `echeances`
- [ ] Elle est réversible : `down()` supprime l'index
- [ ] `doctrine:schema:validate` reste vert après son application
- [ ] `\d echeances` montre l'index sur une base fraîche

## Scénarios d'acceptation couverts

Aucun : tâche de processus
