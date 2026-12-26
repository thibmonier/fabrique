# TASK-081 — Refuser une valeur négative, en français

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-011 |
| Estimation | 2 h |
| Dépend de | TASK-080 |
| Créée le | 2026-12-26 |

## Description

Validation côté serveur, règle 11 : la contrainte du formulaire ne protège rien, elle
informe. Une valeur négative est refusée, le message est en français, et **la valeur
précédente est conservée** — ce dernier point est le vrai critère, et celui qu'un
formulaire mal écrit casse en silence.

## Fichiers à créer ou modifier

- `src/Projet/RemainingWork/RemainingWorkWriter.php`
- `tests/Integration/RemainingWorkTest.php`

## Critères de validation

- [ ] Le refus vient du serveur, et tient même si la contrainte du formulaire est contournée
- [ ] Message en français, sans détail technique
- [ ] La valeur précédente est intacte après un refus

## Scénarios d'acceptation couverts

Valeur négative
