# TASK-088 — Alerte de retard avec sa règle, sa valeur et son seuil

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-012 |
| Estimation | 2 h |
| Dépend de | TASK-087 |
| Créée le | 2026-12-26 |

## Description

Le critère de statut existe ; ce qui manque est l'alerte lisible. Le scénario exige
qu'elle porte **sa règle, sa valeur et son seuil** — c'est-à-dire de quoi vérifier le
chiffre sans ouvrir le code, ce qui est l'objectif du sprint 2 prolongé ici.

L'alerte réutilise le `Reason` de `src/Pilotage` et son `critere_declencheur`
(`echeance_non_facturee`), déjà en base dans `historique_statuts`.

## Fichiers à créer ou modifier

- `src/Pilotage/Reason.php`
- `src/Web/Portfolio/BillingScheduleView.php`

## Critères de validation

- [ ] L'alerte cite la règle, la valeur mesurée et le seuil franchi
- [ ] Aucun nouveau motif créé si un existe déjà
- [ ] Le texte est en français et ne contient aucun identifiant technique

## Scénarios d'acceptation couverts

Retard modéré · Retard critique
