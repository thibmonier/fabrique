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

**Réserve levée par la mesure (US-005, TASK-022).** La cible de deux secondes
pour 95 % des requêtes (NFR-001) est tenue avec une très large marge, mesurée sur
le volume de référence de NFR-002 : 50 personnes, 100 projets, 260 semaines, soit
26 000 lignes de temps, 78 000 saisies de reste à faire et 1 200 échéances.

| Mesure | p50 | p95 | max |
| --- | --- | --- | --- |
| `GET /api/projets/{id}`, HTTP complet, 300 requêtes | 7,7 ms | 12,3 ms | 33,4 ms |
| Lecture des données et calcul, sans HTTP | 2,7 ms | 3,2 ms | 4,8 ms |
| 100 projets calculés à la suite | | | 280,1 ms au total |

Le p95 est à 12,3 ms contre 2 000 ms de cible, soit un facteur de plus de cent.
L'alternative de matérialiser les agrégats par semaine n'a donc pas lieu d'être,
et la décision reste en vigueur.

**Deux réserves sur cette mesure.** Elle est locale et à chaud, donc elle ne dit
rien d'un hébergement partagé ni d'un cache froid. Et la table `temps` ne porte
aucun index sur `projet_id` : cela passe à 26 000 lignes, et c'est le premier
endroit à regarder si le volume grossit. Le test vit dans
`tests/Performance/ReadTimeMeasurementTest.php`, groupe `performance`, exclu de
la suite par défaut parce qu'il vide ses tables.

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Stocker tous les résultats | Un résultat stocké est un résultat à invalider. Avec un recalcul à chaque import et à chaque saisie, le risque de divergence entre écrans dépasse le gain. |
| Cache applicatif sur les indicateurs | Même objection, déplacée d'un cran. À n'envisager que si la mesure de performance l'impose, et alors derrière la règle unique de calcul. |
