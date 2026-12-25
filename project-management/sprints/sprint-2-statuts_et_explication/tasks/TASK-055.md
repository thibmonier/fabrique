# TASK-055 — Combler les écarts de parité constatés

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-034 |
| Estimation | 5 h |
| Dépend de | TASK-054 |
| Créée le | 2026-12-25 |

## Description

Chaque écart trouvé par TASK-054 se corrige à l'endroit unique de décision, jamais par une
vérification locale ajoutée dans un contrôleur : c'est ce qui ferait diverger les canaux une
deuxième fois.

Si un écart vient d'une contradiction entre la spécification et le code, il est signalé et
non tranché en silence (règle du CLAUDE.md).

## Fichiers à créer ou modifier

- `src/Acces/`
- `src/Web/`

## Critères de validation

- [ ] `ChannelParityTest` passe sur toutes les opérations
- [ ] Aucune règle de droit dupliquée entre écran et API
- [ ] Toute contradiction rencontrée est signalée, avec sa source
