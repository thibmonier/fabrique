# TASK-012 — Import rejouable et compte rendu ligne par ligne

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-003 |
| Estimation | 5 h |
| Dépend de | TASK-011 |

## Description

L'idempotence vient de la clé d'unicité, pas d'un contrôle applicatif. Compte rendu : lignes lues, créées, mises à jour, rejetées. Un import ne supprime jamais rien.

## Fichiers à créer ou modifier

- `src/Integration/Import/`

## Critères de validation

- [ ] Deux imports du même fichier donnent le même état
- [ ] Le compte rendu est exact
- [ ] Aucune suppression
