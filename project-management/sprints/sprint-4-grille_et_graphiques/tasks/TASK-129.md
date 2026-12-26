# TASK-129 — Contrôle de composition en intégration continue

| | |
| --- | --- |
| Type | `[OPS] DevOps` |
| User story | *transverse* |
| Estimation | 3 h |
| Dépend de | TASK-108 |
| Créée le | 2026-12-26 |

## Description

Le garde-fou qui manquait. Un contrôle vérifie que chaque écran porte les régions que
`docs/04` lui attribue : quatre cartes d'indicateur sur la fiche, une région d'alertes et
une région d'actions sur l'accueil, au moins un graphique sur la fiche. Il échoue en nommant
l'écran et la région absente.

Sans lui, la dérive reprend au sprint suivant : rien aujourd'hui ne vérifie une structure,
et c'est précisément ce qui a laissé l'application s'éloigner de ses maquettes pendant trois
sprints. Même forme que `check-mockup-coverage.php` et `check-task-coverage.php`.

## Fichiers à créer ou modifier

- `scripts/ci/check-screen-composition.php`
- `.github/workflows/ci.yml`
- `docs/04-design-system.md`

## Critères de validation

- [ ] Le contrôle échoue en nommant l'écran et la région absente
- [ ] Sa mutation est éprouvée : retirer une région fait échouer la CI
- [ ] `diff` et les outils utilisés sont vérifiés présents dans l'image de la CI
- [ ] Il tourne sur une copie fraîche du dépôt, pas seulement en local
