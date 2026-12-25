# TASK-061 — Relevé des versions et des avis de sécurité

| | |
| --- | --- |
| Type | `[OPS]` DevOps |
| User story | US-002 |
| Estimation | 5 h |
| Dépend de | - |
| Créée le | 2026-12-25 |

## Description

ADR-08 écarte Renovate pour le prototype et retient les outils déjà installés : `composer
audit`, `composer outdated --direct`, `npm audit` s'il y a lieu, et la version de l'image
Docker. Rien d'autre à installer.

Le relevé est une sortie lisible par une machine, pour que l'analyse et la rédaction de
l'issue n'aient pas à réinterpréter du texte.

## Fichiers à créer ou modifier

- `Tools/veille/releve.sh`
- `docs/adr/ADR-08-veille-des-versions.md`

## Critères de validation

- [ ] Le relevé tourne dans Docker, jamais sur l'environnement local
- [ ] Il rend du JSON, pas du texte à analyser
- [ ] Aucune dépendance nouvelle n'est installée pour le produire
