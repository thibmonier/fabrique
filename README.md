# Pilotage de projets

Application web de pilotage d'une entité de réalisation de projets : dérive, marge, facturation et staffing. Ce dépôt contient les spécifications du prototype, qui deviendra la v0 s'il est concluant.

Toutes les données sont fictives.

## Contenu

| Emplacement | Contenu |
| --- | --- |
| `CLAUDE.md` | Règles de travail pour Claude Code |
| `docs/01-specification-prototype.md` | Périmètre, exigences et critères d'acceptation |
| `docs/02-regles-de-calcul.md` | Formules, seuils, statuts et cas limites |
| `docs/03-donnees.md` | Modèle de données et format des fichiers d'import |
| `docs/04-design-system.md` | Règles d'interface et composants |
| `docs/05-architecture.md` | Pile technique, modules, API, décisions à prendre |
| `docs/06-cible.md` | Ce que l'outil complet ajoutera après la v0 |
| `design/theme.css` | Couleurs et typographie, thèmes clair et sombre |
| `design/maquettes/` | 10 écrans HTML validés, à ouvrir dans un navigateur |
| `data/` | Jeu fictif, cas limites et résultats attendus |

## Démarrer

1. Créer un dépôt Git privé à partir de ce dossier.
2. Ouvrir `design/maquettes/accueil-directeur.html` pour voir la cible.
3. Installer bear-craft selon sa documentation, puis lancer Claude Code dans le dossier.
4. Suivre les étapes ci-dessous, en validant chaque livrable avant la suivante.

| Étape | Commande | À vérifier avant de continuer |
| --- | --- | --- |
| 1 | `/bear-workflow:init` | Le `CLAUDE.md` existant est conservé |
| 2 | `/bear-workflow:plan` | Le backlog ne dépasse pas `docs/01-specification-prototype.md` |
| 3 | `/bear-gate:check backlog` | Chaque récit cite une référence d'exigence |
| 4 | `/bear-workflow:design` | Les ADR de `docs/05-architecture.md` sont rédigés |
| 5 | `/bear-workflow:start 1` | Le sprint 1 correspond à l'ordre proposé plus bas |
| 6 | `/bear-workflow:implement` | Les tests des règles de calcul passent |

Premier message proposé :

> Lis `CLAUDE.md`, puis tous les fichiers de `docs/`. Ne code rien. Liste les contradictions, les manques et les questions qui bloquent la planification.

## Ordre de réalisation proposé

1. **Socle et calculs** : projet Symfony, intégration continue, import des fichiers, règles de calcul testées avec `data/resultats_attendus.json`.
2. **Projets** : dashboard Projets et fiche projet, droits des deux profils.
3. **Saisie** : point hebdomadaire, reste à faire, notes, demande d'arbitrage.
4. **Accueils** : accueil du chef de projet, puis accueil du directeur.
5. **Synthèse par l'IA**, déploiement de démonstration et bilan.

Commencer par les calculs évite de construire des écrans sur des chiffres faux.
