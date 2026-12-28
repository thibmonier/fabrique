# Changelog

Les changements notables du projet sont consignés ici, au format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/). Le prototype n'a pas encore de numéro de version : chaque section correspond à un sprint, datée du commit de sa revue de clôture.

## [Unreleased]

Sprint 5 — garde-fous et décisions.

### Added

- Planification du sprint 5.
- Ce journal des changements.
- `CLAUDE.md` : règle de méthode pour tout chiffre communiqué.
- `docs/02` : formules de l'écart de marge et de la part facturée.
- `docs/03` : liste fermée des lots (spécification ; le code reste à livrer).

### Changed

- `project-management/architecture/api.md` renvoie à `docs/openapi.yaml`.

## [Sprint 4] - 2026-12-27

### Added

- Grille unique sur les six écrans et quatre cartes en tête de la fiche projet (US-035).
- Deux graphiques en SVG rendus par le serveur sur la fiche projet (US-036).
- Accueil du chef de projet : alertes, « À faire cette semaine » et quatre indicateurs, à l'écran et à l'API (US-023).
- Tests de composition dans un navigateur.
- Méthode : audit Docker ajouté, audits placés avant la revue et la rétrospective.

### Changed

- Écrans reconvergés vers les maquettes validées avant le code ; spécification alignée sur leur contenu.
- Intégration continue ramenée à 4 minutes.

### Fixed

- Entrée « Imports » visible d'un chef de projet qui recevait un 403.
- Fil d'Ariane et état vide du staffing, format des semaines.
- Sections de la fiche projet qui se touchaient.

## [Sprint 3] - 2026-12-26

### Added

- Liste des projets avec santé, dérive, marge et prochain jalon, tri dans l'adresse (US-009).
- Saisie du reste à faire par lot (US-011), échéancier (US-012) et staffing (US-013).
- Règle « maquette avant code » et contrôle de la couverture des scénarios d'acceptation.

### Changed

- L'application ouvre en thème clair, même si le système est en sombre (US-016).

## [Sprint 2] - 2026-12-26

### Added

- Statut calculé sur les six critères de `docs/02` (US-007).
- Rapprochement des identifiants et anomalies d'import nommées (US-004).
- Parité écran / API et contrat OpenAPI vérifiés en intégration continue (US-034).
- Détail du calcul des marges (US-006).
- Veille des versions (US-002).
- Index de lecture sur la table `temps`.
- Cadre commun aux écrans, icônes Lucide, police Plus Jakarta Sans.

### Fixed

- Un coût journalier manquant ne provoque plus d'erreur 500 : les marges sont « non calculables » et la correction est demandée.

## [Sprint 1] - 2026-12-24

### Added

- Spécifications, jeu fictif, maquettes, conception et backlog.
- Socle Docker avec FrankenPHP, PHP 8.6, Symfony 8.2 et PostgreSQL, intégration continue (US-001).
- Import CSV rejouable, ligne à ligne, sans doublon (US-003).
- Connexion des deux profils et droits vérifiés côté serveur (US-008).
- Atterrissage, dérive, avancement et marges (US-005).
- Fiche projet, à l'écran et à l'API (US-010).
