# TASK-137 — docs/05 : tout paquet déclaré, et le champ Décisions applicables des stories

| | |
| --- | --- |
| Type | `[DOC] Documentation` |
| User story | *transverse* |
| Estimation | 1 h |
| Dépend de | - |
| Créée le | 2026-12-27 |

## Description

Action 4 de la rétrospective. `US-036` a livré le SVG serveur que `ADR-06` écarte en toutes
lettres, et rien ne l'a vu : ni la CI, ni la revue, ni moi. La cause est qu'aucun lien mécanique
ne relie une décision a son code.

Deux règles le créent. Un paquet de `composer.json` est nommé dans `docs/05` ou dans un ADR, sinon
il n'a pas été décidé. Et chaque story porte un champ « Décisions applicables » qui cite les ADR
qui la contraignent, ligne par ligne, pour que la contradiction se voie à l'écriture de la story.

## Fichiers à créer ou modifier

- `docs/05-architecture.md`

## Critères de validation

- [ ] La règle des paquets déclarés est écrite et datée
- [ ] Le format du champ « Décisions applicables » est défini
- [ ] Le document dit ce que la règle n'attrape pas : une décision respectée à la lettre et vidée de sens
- [ ] Écrite avant le code, comme l'exige la règle 3

## Scénarios d'acceptation couverts

Aucun : tâche de processus
