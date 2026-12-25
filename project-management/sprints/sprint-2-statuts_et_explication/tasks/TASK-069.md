# TASK-069 — Masquage du coût journalier dans le détail

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-006 |
| Estimation | 2 h |
| Dépend de | TASK-068 |
| Créée le | 2026-12-25 |

## Description

Le détail d'une marge expose les coûts : c'est précisément ce que `US-008` masque pour un
chef de projet. Le masqueur existant est appelé, aucun deuxième mécanisme n'est écrit.

`CostTotalMasker` masque déjà un total portant sur un seul profil, parce que total ÷ jours
redonne le coût journalier. La même précaution vaut ici.

## Fichiers à créer ou modifier

- `src/Acces/Masking/CostTotalMasker.php`
- `src/Web/Portfolio/`

## Critères de validation

- [ ] Le détail passe par le masqueur existant, sans logique dupliquée
- [ ] Un chef de projet ne peut reconstituer aucun coût journalier par division
- [ ] Le directeur voit le détail complet
