# Sprint 3 — Dépendances

## Entre stories du sprint

Aucune des cinq stories n'en bloque une autre : les cinq prérequis sont livrés et
fusionnés. Elles peuvent donc s'exécuter en parallèle, à la réserve des fichiers
partagés ci-dessous.

```mermaid
graph LR
    US007[US-007 statut ✅] --> US009[US-009 liste]
    US008[US-008 parité ✅] --> US009
    US010[US-010 fiche projet ✅] --> US011[US-011 reste à faire]
    US007 --> US012[US-012 échéancier]
    US003[US-003 import ✅] --> US013[US-013 staffing]
    US008 --> US016[US-016 thème clair]
    US009 -.attend le sprint 4.-> US014[US-014 dashboard]
    US016 -.attend le sprint 4.-> US017[US-017 graphiques]
```

## Vers les sprints précédents

| Story | S'appuie sur | Apporté par |
| --- | --- | --- |
| US-009 | Le statut sur six critères, et la parité écran / API | `c9e8a5b`, sprint 1 |
| US-011 | La fiche projet et son détail de calcul | `0f9cc72`, `e1ff8b7` |
| US-012 | Le critère « échéance non facturée » de `docs/02` | `c9e8a5b` |
| US-013 | Les faits d'import et la table `temps` | sprint 1, index `2fcb45a` |
| US-016 | La coquille commune et son contrôleur de thème | `0f9cc72`, `fb38de2` |

## Fichiers partagés, à surveiller

Le conflit subi à la fusion de la PR #2 et la séquence `US-007` puis `US-006` du
sprint 2 ont montré ce que coûte l'inverse. Ces fichiers sont écrits par plus d'une
story : les tâches qui les touchent doivent être séquencées, pas parallélisées.

| Fichier | Stories | Décision |
| --- | --- | --- |
| `templates/_shell.html.twig` (menu, entrées) | US-009, US-012, US-013 | Une seule tâche ajoute les trois entrées de menu, dans `US-009` |
| `assets/styles/app.css` | US-009, US-011, US-012, US-013 | Chaque story ajoute sa section en fin de fichier, jamais au milieu |
| `docs/openapi.yaml` | les quatre stories avec API | Régénéré en fin de sprint par une tâche dédiée ; le garde-fou de CI le vérifie |
| `src/Web/Portfolio/` | US-009, US-012 | `US-009` crée la vue de liste, `US-012` l'échéancier à côté, sans la modifier |
| `assets/controllers/theme_controller.js` | US-016 seule | Aucun partage |

## Dépendances externes

| Dépendance | État | Note |
| --- | --- | --- |
| Maquette de la liste des projets | ✅ disponible | Le tableau « Mes projets » de `accueil-chef-de-projet.html`, en clair et en sombre |
| Maquette `dashboard-staffing.html` | ✅ disponible | Sert de référence de mise en forme pour `US-013` |
| `docs/02` — critère « échéance non facturée » | ✅ spécifié | Seuils 5 et 15 jours |
| `docs/03` — tables de ce sprint | ✅ **déjà créées** | `reste_a_faire`, `echeances`, `affectations`, `besoins`, `absences` existent depuis `Version20261224000001`. Aucune migration nouvelle n'est nécessaire. |
