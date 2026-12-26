# TASK-072 — Tests de la liste des projets contre le jeu de référence

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-009 |
| Estimation | 4 h |
| Dépend de | - |
| Créée le | 2026-12-26 |

## Description

Les cinq scénarios de la story avant le code, comme l'impose le CLAUDE.md du projet pour
toute règle de lecture dérivée d'un calcul.

Le tri par dérive décroissante, le périmètre selon le profil, l'état vide, et le projet
dont les jours vendus valent zéro — dont la dérive n'est pas calculable et qui doit donc
être orange, exactement comme `docs/02` le demande déjà pour la fiche.

La phase rouge doit être observée, pas supposée : un test qui échoue parce qu'une classe
manque ne prouve rien sur la règle.

## Fichiers à créer ou modifier

- `tests/Web/ProjectListTest.php`
- `data/resultats_attendus.json`

## Critères de validation

- [ ] Un test par scénario, les cinq nommés dans le test
- [ ] Les tests échouent avant le code, et l'échec est constaté
- [ ] L'attendu du tri et de la dérive vient de `data/resultats_attendus.json`

## Scénarios d'acceptation couverts

Tri par dérive par défaut · Le directeur voit les douze projets · Changement de tri · Aucun projet · Dérive non calculable
