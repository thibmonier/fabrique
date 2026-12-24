# ADR-03 — Calcul à la lecture, statuts historisés

- **Statut** : accepté, sous réserve de mesure
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, `docs/02-regles-de-calcul.md`, ACC-10, DAS-01

## Contexte

Les indicateurs — atterrissage, dérive, marges, intercontrat, besoins non
couverts — dérivent tous des temps, des affectations et du reste à faire.
ACC-10 impose un recalcul du statut à chaque import et à chaque saisie.
DAS-01 impose qu'un chiffre affiché à deux endroits soit identique.
`docs/03` impose d'historiser le statut calculé à chaque changement, avec le
critère déclencheur, sans quoi « depuis quand ce projet est-il rouge ? » reste
sans réponse.

## Décision

Calculer à la lecture. Ne stocker que les statuts, historisés à chaque
changement avec leur critère déclencheur.

## Conséquences

**Favorables.** Aucun cache à invalider, donc aucune divergence possible entre
deux écrans : la cause première de R-04 disparaît par construction. Les règles
restent du PHP pur, testables en quelques millisecondes contre
`data/resultats_attendus.json`.

**Défavorables.** Chaque affichage recalcule. C'est la décision la plus exposée
du prototype.

**Réserve, à lever par la mesure.** La cible de deux secondes pour 95 % des
requêtes (NFR-001) doit être vérifiée sur le volume de référence : 50 personnes,
100 projets, 5 ans d'historique (NFR-002). Cette mesure est à faire dès le
premier lot, « Socle et calculs », avant de construire les écrans. Si elle
échoue, l'alternative est de matérialiser les agrégats par semaine, sans jamais
dupliquer la règle de calcul elle-même (NFR-010).

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Stocker tous les résultats | Un résultat stocké est un résultat à invalider. Avec un recalcul à chaque import et à chaque saisie, le risque de divergence entre écrans dépasse le gain. |
| Cache applicatif sur les indicateurs | Même objection, déplacée d'un cran. À n'envisager que si la mesure de performance l'impose, et alors derrière la règle unique de calcul. |
