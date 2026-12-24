# Backlog Index

> Dernière mise à jour : 2026-12-24

---

## Résumé Global

| Type | 🔴 To Do | 🟡 In Progress | ⏸️ Blocked | 🟢 Done | Total |
|------|----------|----------------|------------|---------|-------|
| EPICs | 0 | 0 | 0 | 0 | 0 |
| User Stories | 0 | 0 | 0 | 0 | 0 |
| Tasks | 0 | 0 | 0 | 0 | 0 |

---

## EPICs

| ID | Nom | Statut | Priorité | US | Progression |
|----|-----|--------|----------|-----|-------------|
| - | Aucun EPIC créé | - | - | - | - |

---

## Sprint Actuel

_Aucun sprint actif_

---

## Backlog Priorisé (Hors Sprint)

| US | EPIC | Points | Priorité | Statut |
|----|------|--------|----------|--------|
| - | - | - | - | - |

---

## À porter au backlog lors de sa génération

Le backlog n'est pas encore généré : il le sera par
`/bear-workflow:plan --only=backlog`, à partir de `project-management/prd.md`.
Les exigences ci-dessous sont déjà portées par le PRD et devront donner une
story.

| Exigence | Sujet | Où elle est déjà inscrite |
|----------|-------|---------------------------|
| NFR-026 | Contrôle automatisé et régulier des versions des outils et des dépendances, constats regroupés dans **une seule issue ou PR**, jamais une par dépendance | `docs/05` section « Maintenance des versions », PRD § 6.5, ADR-08 |

Cette story appartient au lot 1 de l'ordre de réalisation, « Socle et calculs » :
la compatibilité PHP 8.6 de chaque dépendance est à vérifier avant de figer
`composer.json` (CT-01), et le contrôle régulier est l'outil de cette
vérification.

---

## Légende Statuts

| Icône | Statut | Description |
|-------|--------|-------------|
| 🔴 | To Do | Pas encore commencé |
| 🟡 | In Progress | En cours de réalisation |
| ⏸️ | Blocked | Bloqué par un obstacle |
| 🟢 | Done | Terminé |

### Workflow

```
🔴 To Do ──→ 🟡 In Progress ──→ 🟢 Done
     │              │
     │              ↓
     └────→ ⏸️ Blocked ←────┘
                │
                ↓
           🟡 In Progress
```
