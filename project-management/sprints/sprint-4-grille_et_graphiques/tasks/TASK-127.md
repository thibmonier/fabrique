# TASK-127 — Les quatre cartes dans le gabarit de la fiche

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-037 |
| Estimation | 3 h |
| Dépend de | TASK-126 |
| Créée le | 2026-12-26 |

## Description

Les six cartes de chiffres bruts deviennent les quatre cartes validées : Atterrissage,
Marge à terminaison, Facturé, Avancement. Le vendu, le consommé et le reste à faire passent
en sous-ligne de l'atterrissage — ils ne disparaissent pas.

Même fichier que TASK-111 : cette fiche vient après, jamais en parallèle.

## Fichiers à créer ou modifier

- `templates/acces/projet.html.twig`

## Critères de validation

- [ ] Quatre cartes, dans l'ordre de la maquette validée
- [ ] Aucun chiffre aujourd'hui visible n'est perdu
- [ ] Comparée à la maquette par capture, dans les deux thèmes
- [ ] La rangée est pleine : plus de trou à droite

## Scénarios d'acceptation couverts

Quatre cartes, dans l'ordre validé · Les chiffres bruts restent lisibles · Le facturé rapporté au contrat
