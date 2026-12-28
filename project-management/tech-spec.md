# Spécification technique — Pilotage de projets

## Informations

| | |
| --- | --- |
| Produit | Pilotage de projets (dépôt `fabrique`) |
| Version | 1.0 |
| Date | 2026-12-24 |
| Track | Enterprise, phase 3 sur 4 — Conception |
| Entrée | `project-management/prd.md` (41 FR, 26 NFR), `project-management/analysis/constraints.md` (40 contraintes) |
| Source de vérité | `docs/01` à `docs/06`. Cette spécification technique **dérive** de la spécification fonctionnelle, elle ne la remplace pas. |

### Historique des révisions

| Version | Date | Changement |
| --- | --- | --- |
| 1.0 | 2026-12-24 | Première rédaction. Les 7 ADR de `docs/05` sont rédigés, ADR-06 reste ouvert. ADR-08 ajouté pour le suivi des versions. |
| 1.1 | 2026-12-24 | ADR-06 tranché : Symfony UX Chart.js. ADR-08 tranché : aucun outil externe. ADR-09 ajouté : CSS natif plutôt qu'un framework. |

## 1. Vue d'ensemble

### 1.1 Objet

Décrire comment les 41 exigences fonctionnelles et 26 exigences non
fonctionnelles du PRD se réalisent sur la pile arrêtée par `docs/05`.

### 1.2 Contexte

La pile n'est pas à choisir : `docs/05-architecture.md` l'arrête. Le travail de
conception a donc porté sur trois choses : rédiger les décisions laissées
ouvertes (les ADR), poser le modèle de données à partir de `docs/03`, et
dessiner l'API qui doit couvrir toute action d'écran.

### 1.3 Objectifs

1. Qu'un chiffre affiché à deux endroits soit identique, par construction et non par vigilance.
2. Que les droits soient vérifiés une fois, côté serveur, pour l'écran comme pour l'API.
3. Que les règles de calcul soient testables en quelques millisecondes, avant tout écran.
4. Que la pile tienne ensemble, prouvé par un déploiement (PT-06).

### 1.4 Non-objectifs

Tout ce que `docs/01` exclut, et en particulier : dashboards Staffing et
Finance, synchronisations automatiques, e-mails, délégations, rôles fins,
compte d'entreprise. Aucune de ces fonctions n'est préparée « au cas où »
(CT-06).

### 1.5 Couverture des exigences

| Exigences | Couvertes par |
| --- | --- |
| FR-001 à FR-006 (projets) | § 3 modèle, § 4 API, module Projet |
| FR-007 à FR-011 (suivi) | § 4 API, module Suivi |
| FR-012 à FR-014 (dashboards) | § 5 module Pilotage, ADR-03 |
| FR-015 à FR-022 (accueils) | § 4 API, module Pilotage |
| FR-023 à FR-026 (imports) | § 3 clés d'unicité, module Intégration, ADR-04 |
| FR-027 à FR-029 (API) | § 4 en entier |
| FR-030 à FR-034 (interface) | § 5.2, ADR-02, ADR-06 |
| FR-035 à FR-041 (IA) | § 7 sécurité, ADR-07 |
| NFR-001 à NFR-003 (performance) | § 8, ADR-03 |
| NFR-004 à NFR-009 (droits, données) | § 7, `architecture/security.md` |
| NFR-010 à NFR-014 (justesse) | § 5.1, § 10 |
| NFR-015 à NFR-018 (accessibilité) | § 5.2 |
| NFR-019 à NFR-024 (qualité) | § 10, § 11 |
| NFR-025 (langues) | Convention du dépôt |
| NFR-026 (versions) | § 11.3, ADR-08 |

## 2. Architecture

### 2.1 Contexte (C4 niveau 1)

Détail : `architecture/c4-context.md`.

```mermaid
graph LR
    U["Chef de projet<br/>Directeur<br/>Administrateur"]
    APP["<b>Pilotage de projets</b><br/>Symfony 8.2 / PHP 8.6"]
    FIC["Fichiers CSV"]
    IA["Fournisseur d'IA"]
    U --> APP
    FIC -->|"import manuel"| APP
    APP -->|"texte anonymisé"| IA
    classDef s fill:#1f6feb,stroke:#0b4fb8,color:#fff
    class APP s
```

### 2.2 Conteneurs (C4 niveau 2)

Détail : `architecture/c4-container.md`.

```mermaid
graph TB
    WEB["FrankenPHP + Caddy"] --> APP["Symfony 8.2 · API Platform 5<br/>Twig · Stimulus · Live Components"]
    APP --> DB[("PostgreSQL<br/>données, files, cache")]
    APP --> WORKER["Messenger + Scheduler"]
    WORKER --> DB
    classDef c fill:#1f6feb,stroke:#0b4fb8,color:#fff
    class WEB,APP,WORKER c
```

### 2.3 Composants (C4 niveau 3)

Détail : `architecture/c4-component.md`. Sept modules, dont un seul calcule.

### 2.4 Pile technique

| Composant | Choix | À vérifier au démarrage |
| --- | --- | --- |
| Framework | Symfony 8.2 | Dernière version corrective |
| Langage | PHP 8.6 | Compatibilité de chaque dépendance ; repli sur 8.5 |
| Serveur | FrankenPHP avec Caddy | Extensions disponibles pour PHP 8.6 |
| API | API Platform 5 | Compatibilité avec PHP 8.6 |
| Base de données | PostgreSQL | Sert aussi aux files et au cache |
| Interface | Twig, Stimulus, Live Components | ADR-02 |
| Graphiques | Symfony UX Chart.js | ADR-06 |
| Styles | CSS natif et `design/theme.css` | ADR-09, aucun framework CSS |
| Asynchrone | Messenger et Scheduler | Transport en base au départ |

### 2.5 Décisions

| ADR | Sujet | Statut |
| --- | --- | --- |
| ADR-01 | Application unique en modules | Accepté |
| ADR-02 | Twig, Stimulus, Live Components | Accepté |
| ADR-03 | Calcul à la lecture, statuts historisés | Accepté **sous réserve de mesure** |
| ADR-04 | Format CSV comme contrat des connecteurs | Accepté |
| ADR-05 | Démonstration sur Railway | Accepté sous réserve de vérification |
| ADR-06 | Bibliothèque de graphiques | Accepté — Symfony UX Chart.js |
| ADR-09 | CSS natif plutôt qu'un framework CSS | Accepté pour le prototype |
| ADR-07 | Fournisseur d'IA derrière un point d'accès unique | Interface acceptée, fournisseur ouvert |
| ADR-08 | Suivi des versions sans outil externe | Accepté |

## 3. Modèle de données

Détail complet, diagramme entité-relation, clés d'unicité et index :
`architecture/erd.md`.

Deux points structurants :

1. **Aucun indicateur calculé n'est stocké** (ADR-03). Seul `statut_calcule` l'est, historisé à chaque changement avec son critère déclencheur, parce que `docs/03` l'exige : sans lui, « depuis quand ce projet est-il rouge ? » n'a pas de réponse.
2. **Les clés d'unicité des fichiers d'import sont les contraintes d'unicité de la base.** C'est ce qui rend FR-025 — rejouer un import sans doublon — vérifiable plutôt que promis.

### 3.1 Migrations

Doctrine Migrations. Le code étant neuf, aucune migration de reprise : la
première migration crée le schéma. Le jeu fictif se charge par une commande, en
local comme sur la démonstration (`docs/05`, Environnements).

## 4. API

Détail complet, endpoints, schémas de requête et de réponse, codes d'erreur :
`docs/openapi.yaml`, le contrat que la CI vérifie.

Principe, FR-027 : **toute action possible à l'écran existe comme opération
d'API, et un test échoue si une action n'en a pas**. Le contrat OpenAPI est
généré et vérifié en intégration continue (NFR-023).

Un point de conception mérite d'être relevé : sur un projet qui n'appartient
pas au chef de projet, l'API répond **404 et non 403**. Un 403 révélerait
l'existence du projet, et donc la composition du portefeuille de l'entité.

## 5. Composants

### 5.1 Le module Pilotage

C'est le cœur, délibérément pauvre en technique :

- **PHP pur**, sans base de données ni framework (CT-03, NFR-003).
- **Ne dépend que de la couche Partagé.** Les données des autres modules lui arrivent en structures simples, construites par Intégration ou par Web. Il ne reçoit jamais leurs entités : les flux de lecture du diagramme de composants ne sont pas des dépendances de code.
- **Une règle de calcul à un seul endroit** (NFR-010) : c'est ce qui garantit FR-014 par construction.
- **Les seuils sont des paramètres**, pas des constantes (NFR-011).
- **Tests écrits avant le code**, contre `data/resultats_attendus.json` (NFR-012), cas limites de `docs/02` compris (NFR-013).

### 5.2 Interface

Twig, Stimulus et Live Components (ADR-02). Cinq écrans développés sur dix
maquettés.

| Exigence | Mise en œuvre |
| --- | --- |
| NFR-015 | Chaque écran utilisable au clavier |
| NFR-016 | Contraste des graphiques d'au moins 3:1 |
| NFR-017 | Conformité à la maquette, en thème clair **et** sombre |
| NFR-018 | Cas vides, en erreur et données manquantes traités |
| FR-030, FR-031 | Thème clair par défaut, choix conservé entre sessions |
| FR-032 | Graphiques en clair **même en thème sombre**, option séparée |
| FR-034 | Export et impression en clair quel que soit le thème |

FR-032 et FR-034 ne sont pas des réglages courants. Ils ont emporté le choix
d'ADR-06 : Chart.js tient ses couleurs de sa configuration JavaScript, pas de la
cascade CSS, si bien qu'un graphique garde la palette qu'on lui donne quel que
soit le thème de la page. Contrepartie : le `<canvas>` est opaque au clavier et
aux lecteurs d'écran, donc le tableau de données exigé par `docs/04` **est** le
chemin clavier, pas un supplément.

### 5.3 Infrastructure

Une image Docker, FrankenPHP avec Caddy, PostgreSQL. Local : Docker Compose,
une commande pour démarrer et charger le jeu fictif. Date de référence réglable,
pour rejouer le jeu fictif au 18 janvier 2027 (`docs/05`).

## 6. Intégrations

| Intégration | Nature | Contrat |
| --- | --- | --- |
| Fichiers CSV | Entrante, manuelle | Format de `docs/03`, ADR-04 |
| Fournisseur d'IA | Sortante | Point d'accès unique du module Assistance, ADR-07 |

Aucune autre : les synchronisations automatiques, les e-mails et les
délégations sont exclus du prototype.

### 6.1 Traitements asynchrones

Messenger et Scheduler, transport en base au départ. Trois usages : import d'un
fichier, recalcul des statuts après import, appel au modèle d'IA. Le recalcul
reste synchrone à la saisie, puisque FR-020 exige un statut recalculé à chaque
saisie.

## 7. Sécurité

Détail complet : `architecture/security.md`.

Principe : **tout ce qui n'est pas explicitement autorisé est refusé**
(NFR-005), vérifié côté serveur, à l'identique pour l'écran, l'API, les exports
et les totaux (NFR-004).

| Sujet | Décision |
| --- | --- |
| Authentification | Comptes locaux, hachage par le composant Security, limitation des tentatives |
| Session | Cookie `HttpOnly`, `Secure`, `SameSite=Lax` |
| Autorisation | Deux rôles, traduits du tableau de droits de `docs/01` |
| Filtrage | S'applique **aussi aux totaux**, pas seulement aux listes |
| Masquage | Un total laissant déduire le coût d'une personne est masqué (NFR-006) |
| Injection | Requêtes préparées, validation des entrées, échappement Twig |
| CSRF, CSP | Protection CSRF, politique de sécurité du contenu |
| Secrets | Hors du dépôt (NFR-009) |
| Anonymisation | Codes avant tout envoi à l'IA, **notes comprises**, test sur chaque requête (FR-038) |

Le point le plus fragile est l'anonymisation, parce qu'elle porte sur du texte
libre. Elle doit être **refusante par défaut** : un segment ressemblant à un nom
propre non reconnu bloque l'appel plutôt que de partir. Un faux positif coûte
une synthèse, un faux négatif coûte une fuite.

## 8. Performance

| Cible | Valeur | Source |
| --- | --- | --- |
| Affichage d'un écran | < 2 s pour 95 % des requêtes | NFR-001 |
| Volume de référence | 50 personnes, 100 projets, 5 ans | NFR-002 |
| Tests de calcul | Quelques millisecondes | NFR-003 |

**Aucune autre cible n'est inscrite.** Le gabarit propose « API < 200 ms »,
« 1000+ utilisateurs simultanés » et « 99,9 % de disponibilité » : ces valeurs
ne figurent nulle part dans `docs/`, et la règle 6 interdit d'introduire un
chiffre qui ne vienne pas du projet.

**Mesure à faire en premier.** ADR-03 fait reposer tout l'affichage sur un
calcul à la lecture. La cible de deux secondes doit être mesurée sur le volume
de référence dès le lot 1, avant de construire les écrans. C'est le point de
rupture le plus probable de cette conception.

## 9. Gestion des erreurs

Format RFC 7807 (`application/problem+json`), messages en français (NFR-025).
Table complète dans `docs/openapi.yaml`.

| Situation | Traitement |
| --- | --- |
| Ligne d'import en erreur | Rejetée et listée avec son numéro ; les autres lignes sont importées (FR-026) |
| Identifiant inconnu à l'import | Crée une anomalie, **jamais un objet** (`docs/03`) |
| Ligne absente d'un nouvel import | Signalée ; un import ne supprime rien (`docs/03`) |
| Indicateur non calculable | « Non calculable », statut orange, demande de correction (`docs/02`) |
| Division par zéro potentielle | Cas limites explicites de `docs/02`, couverts par `data/cas-limites/` |
| IA coupée ou plafond atteint | 503, **l'application continue** (FR-039, FR-040) |
| Saisie concurrente sur un même lot | 409 |

Les cas « non calculable » ne sont pas des erreurs techniques mais des états
métier spécifiés : jours vendus à zéro, aucun reste à faire saisi, équipe
entièrement en congés. Ils doivent produire un statut et un message, pas une
exception.

## 10. Stratégie de tests

| Niveau | Portée | Outil |
| --- | --- | --- |
| Règles de calcul | Toutes les formules, tous les seuils, tous les cas limites de `docs/02` | PHPUnit, PHP pur, sans base ni framework |
| Droits | Chaque opération × deux rôles × projet possédé ou non × non authentifié, **sur l'écran et sur l'API** (FR-028) | PHPUnit |
| Imports | Rejouabilité, doublon exact, projet inconnu, ligne absente, ancienneté du reste à faire | PHPUnit, jeux de `data/cas-limites/` |
| Anonymisation | Chaque requête sortante vers le modèle, notes comprises (FR-038) | PHPUnit |
| Parcours | Les parcours principaux des cinq écrans | Tests de navigateur |

### 10.1 Référence de vérité

`data/resultats_attendus.json`, recalculé séparément de la génération des CSV.
Les tests des règles de calcul sont écrits **avant** le code (NFR-012).

### 10.2 Couverture

| Portée | Cible | Collecte |
| --- | --- | --- |
| Code de calcul | 90 % des **branches** | Xdebug, `pathCoverage="true"` |
| Reste | 90 % des **lignes** | PCOV |

**La couverture se collecte hors de FrankenPHP, par le SAPI CLI.** La
documentation officielle de FrankenPHP range pcov parmi les extensions non
supportées, non thread-safe. Les tests de règles de calcul n'en souffrent pas :
ils sont du PHP pur, sans serveur (CT-15).

**À vérifier au démarrage** : qu'un Xdebug stable existe pour PHP 8.6. Au
8 septembre 2026, seule une préversion était publiée (CT-16, R-16). À défaut, se
rabattre sur la couverture de lignes et compenser par les cas limites, déjà
exigés par `docs/02`.

### 10.3 Pourquoi les branches sur le calcul

Une règle à trois paliers peut afficher 100 % de couverture de lignes sans
qu'un seul seuil ait été franchi. La couverture de branches dit si chaque
comparaison a été éprouvée dans les deux sens. Sur un produit dont le cœur est
un jeu de seuils, c'est la seule métrique qui signifie quelque chose.

## 11. Intégration continue et livraison

### 11.1 Contrôles à chaque livraison

| Contrôle | Seuil | Exigence |
| --- | --- | --- |
| PHPStan | Niveau maximal, **sans liste d'erreurs tolérées** | NFR-019 |
| Style | PER-CS 3.0 | NFR-020 |
| Couverture | 90 % branches sur le calcul, 90 % lignes ailleurs | NFR-021 |
| Dépendances entre modules | Aucun écrit d'un module dans les tables d'un autre | NFR-022 |
| Contrat OpenAPI | Généré et vérifié, à jour | NFR-023 |
| Analyse des dépendances | Avis de sécurité | NFR-009 |

### 11.2 Déploiement

Image Docker unique. Démonstration sur Railway ou équivalent (ADR-05), données
fictives seulement. Migrations appliquées au déploiement. Accès protégé par mot
de passe.

### 11.3 Maintenance des versions

NFR-026 : un contrôle automatisé passe à intervalle régulier sur les versions
des outils et des dépendances, et **regroupe ses constats dans une seule issue
ou pull request**, jamais une par dépendance. Il couvre les dépendances
Composer, l'image de base, les actions d'intégration continue, et signale les
avis de sécurité.

**Aucun outil externe** (ADR-08) : `composer audit`, `composer outdated --direct`,
`npm audit` si une dépendance front existe, et la comparaison de l'étiquette de
l'image Docker. S'y ajoute une analyse de compatibilité et de criticité, pour que
la mise à jour puisse être lancée dans la foulée plutôt que d'ouvrir une enquête.
Renovate reste un bon candidat pour l'architecture définitive, pas pour le
prototype. À cadrer dans tous les cas : regrouper les mises à jour correctives,
mais sortir les montées majeures en PR distinctes — une montée majeure de
Symfony ou d'API Platform ne se relit pas au milieu d'une dizaine d'autres.

Ce contrôle ne remplace pas l'analyse des dépendances à chaque livraison : l'une
bloque une livraison vulnérable, l'autre entretient la pile sans attendre
qu'une livraison la révèle.

## 12. Observabilité

Le prototype n'a aucune exigence de supervision dans `docs/`. Trois journaux
sont en revanche exigés par le métier, et ce sont eux qui tiennent lieu
d'observabilité :

| Journal | Contenu | Exigence |
| --- | --- | --- |
| Accès | Chaque accès, par utilisateur | `docs/03`, module Accès |
| Imports | Date, auteur, nombre de lignes, rejets | `docs/03`, FR-024 |
| Appels d'IA | Chaque appel avec son coût, face au plafond | FR-039 |

Aucune cible de disponibilité n'est inscrite : `docs/` n'en donne aucune.

## 13. Ce qui reste ouvert

| Sujet | État | Échéance souhaitable |
| --- | --- | --- |
| Accessibilité du `<canvas>` de Chart.js (ADR-06) | À vérifier au lecteur d'écran | Pendant le lot 1, avant de construire les dashboards |
| ADR-03, calcul à la lecture | Accepté sous réserve de mesure | Mesure dès le lot 1 |
| Xdebug stable pour PHP 8.6 | À vérifier | Avant de figer la stratégie de couverture |
| FrankenPHP sur Railway | À vérifier | Avant PT-06 |
| Extensions PHP 8.6 sous FrankenPHP | À vérifier | Au démarrage |
