# TASK-087 — Vue de l'échéancier : états et reste à facturer

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-012 |
| Estimation | 4 h |
| Dépend de | TASK-086 |
| Créée le | 2026-12-26 |

## Description

La table `echeances` existe : `projet_id`, `libelle`, `date_prevue`, `montant`, `etat`.
La vue en tire les trois états — à facturer, facturée, encaissée — et le reste à facturer
sur le CA produit.

Le facturé d'avance est le cas où le facturé dépasse le produit : un montant négatif de
reste à facturer n'est pas une erreur, c'est une information à nommer. La règle de
`docs/04` s'applique : c'est le sens du chiffre qui décide de sa couleur, pas son signe.

## Fichiers à créer ou modifier

- `src/Web/Portfolio/BillingScheduleView.php`
- `src/Web/Portfolio/BillingScheduleRepository.php`

## Critères de validation

- [ ] Les trois états sont distingués
- [ ] Le reste à facturer est calculé sur le CA produit, pas sur le montant du contrat
- [ ] Le facturé d'avance est nommé, pas affiché comme un reste négatif

## Scénarios d'acceptation couverts

États de l'échéancier · Facturé d'avance
