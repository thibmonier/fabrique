# TASK-094 — Absences sans motif, et périmètre du chef de projet

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-013 |
| Estimation | 3 h |
| Dépend de | TASK-093 |
| Créée le | 2026-12-26 |

## Description

Deux exigences de confidentialité dans une seule tâche, parce qu'elles tiennent au même
endroit.

Les jours d'absence apparaissent, **aucun motif n'est affiché** : la table `absences` n'en
porte pas, et c'est voulu — ne pas en ajouter. Un motif d'absence est une donnée de santé
possible ; `docs/01` ne le demande pas et la règle 11 interdit de journaliser des données
personnelles complètes.

Le chef de projet ne voit que les équipes de ses projets, ce qui est une règle de droits
vérifiée côté serveur.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/StaffingView.php`
- `src/Acces/AccessPolicy.php`

## Critères de validation

- [ ] Aucun motif d'absence n'est lu ni affiché
- [ ] Le périmètre est appliqué côté serveur, pas par un filtre d'affichage
- [ ] Aucune colonne de motif n'est ajoutée à la base

## Scénarios d'acceptation couverts

Chef de projet limité à ses équipes · Aucun motif d'absence
