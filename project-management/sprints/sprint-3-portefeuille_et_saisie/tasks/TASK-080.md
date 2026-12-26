# TASK-080 — Enregistrer une saisie avec son auteur et sa date

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-011 |
| Estimation | 3 h |
| Dépend de | TASK-079 |
| Créée le | 2026-12-26 |

## Description

La table `reste_a_faire` existe depuis `Version20261224000001` : `projet_id`, `lot`,
`date_saisie`, `jours`, `auteur_id`, avec la date dans la clé primaire. Elle est donc déjà
historisée par conception — aucune migration n'est nécessaire, et c'est le genre
d'hypothèse qu'il valait mieux vérifier avant d'en écrire une.

L'écriture appartient au module Projet. Pilotage reste du PHP pur et ne touche à aucune
table.

## Fichiers à créer ou modifier

- `src/Projet/RemainingWork/RemainingWorkEntry.php`
- `src/Projet/RemainingWork/RemainingWorkWriter.php`

## Critères de validation

- [ ] L'auteur et la date viennent du serveur, jamais du formulaire
- [ ] Aucune migration ajoutée : la table existe
- [ ] Deptrac reste à zéro violation

## Scénarios d'acceptation couverts

Saisie sur un lot · Ajustement par le directeur
