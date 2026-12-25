# Sprint 2 — Dépendances

## Entre stories du sprint

Aucune. Les cinq stories touchent des modules disjoints, ce qui les rend
parallélisables — l'inverse du sprint 1, où `US-003` et `US-008` attendaient `US-001`,
puis `US-005` attendait `US-003`, puis `US-010` attendait les deux.

```mermaid
graph LR
    US007["US-007 · Statut<br/>src/Pilotage"]
    US004["US-004 · Anomalies<br/>src/Integration"]
    US034["US-034 · Parité et OpenAPI<br/>src/Web/Api"]
    US002["US-002 · Veille<br/>.github"]
    US006["US-006 · Marges<br/>src/Web/Portfolio"]
```

## Vers le sprint 1

| US | Bloquée par | État |
| --- | --- | --- |
| US-002 | US-001 Socle technique et CI | ✅ `done` |
| US-004 | US-003 Import CSV rejouable | ✅ `done` |
| US-006 | US-005 Calculs du projet | ✅ `done` |
| US-007 | US-005 Calculs du projet | ✅ `done` |
| US-034 | US-001, US-008 Connexion et droits | ✅ `done` |

## Fichiers partagés, à surveiller

Les stories sont indépendantes par leur module, pas par tous leurs fichiers. Trois
points de contact exigent une coordination plutôt qu'une écriture concurrente :

| Fichier | Stories concernées | Règle |
| --- | --- | --- |
| `.bmad/sprint-status.yaml` | toutes | Écriture par un seul auteur à la fois |
| `var/openapi.yaml` et la configuration API Platform | US-034, et toute story qui ajoute un champ | US-034 fixe le contrat ; les autres la préviennent au lieu de le modifier |
| `templates/acces/projet.html.twig` | US-006 (marges), US-007 (pastille de statut) | Les deux touchent la fiche projet : séquencer, ou découper par bloc |
| `src/Pilotage/DriftThreshold.php` | US-007 | Y absorber la dérive plutôt que de la dupliquer : `shortcut:` l'annonce déjà |

## Dépendances externes

Aucune. Rien de ce sprint n'attend un service tiers, une clé ou une validation hors
du dépôt.
