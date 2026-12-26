# TASK-118 — Service d'alertes de l'accueil

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-023 |
| Estimation | 5 h |
| Dépend de | TASK-117 |
| Créée le | 2026-12-26 |

## Description

Les alertes viennent des six critères de statut livrés par US-007 au sprint 2 et des
échéances en retard livrées par US-012 : elles sont appelées, jamais recalculées. Le
service classe par gravité puis par ancienneté et restreint au périmètre de la personne.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/HomeAlertsService.php`
- `src/Web/Portfolio/HomeAlert.php`

## Critères de validation

- [ ] Aucune règle de statut ni de seuil n'est dupliquée (NFR-010)
- [ ] Le classement est stable quand gravité et ancienneté s'égalent
- [ ] Le périmètre de droits est appliqué côté serveur
- [ ] Les seuils restent des paramètres, pas des constantes (NFR-011)

## Scénarios d'acceptation couverts

Classement par gravité · Projets d'autres chefs de projet
