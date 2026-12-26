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

## Prérequis

- Docker avec Compose v2. Rien d'autre : PHP, Composer et PostgreSQL tournent dans les conteneurs.
- Les ports 8080 (application) et, en interne seulement, 5432 (PostgreSQL).

## Installation et démarrage

```bash
docker compose up --build
```

Cette seule commande construit l'image (FrankenPHP, PHP 8.6), démarre PostgreSQL, installe les dépendances Composer au premier lancement et sert l'application.

- Page de santé : <http://localhost:8080/sante>
- Point d'entrée de l'API : <http://localhost:8080/api>

Aucun secret n'est versionné : PostgreSQL n'est joignable que depuis le réseau Compose (pas de port publié) et `APP_SECRET` est généré à chaque démarrage s'il n'est pas fourni.

### Schéma et jeu fictif

Le jeu fictif ne se charge pas au démarrage du conteneur, mais par une commande dédiée, à lancer après `docker compose up` :

```bash
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction   # crée le schéma
docker compose exec app php bin/console app:dataset:load                               # charge data/*.csv
```

`app:dataset:load` remplace le contenu des 13 tables par celui des fichiers de `data/` (28 collaborateurs, 12 projets, 526 temps…) et affiche le nombre de lignes par table. Elle est relançable sans doublons. Limite (`shortcut:` dans `DatasetLoader`) : elle écrit directement dans les tables de tous les modules ; les interfaces d'écriture par module arrivent avec les vrais imports (US-003).

### Comptes et droits (US-008)

Deux profils : chef de projet (ses projets) et directeur (tous). Les droits sont décidés à un seul endroit, `App\Acces\Domain\AccessPolicy`, que l'écran, l'API et le futur export appellent par `App\Acces\Http\AccessGate`. Aucun mot de passe n'est versionné : la commande suivante crée les comptes fictifs (chefs de projet C01 à C04 et un directeur) avec des mots de passe générés, affichés une seule fois.

```bash
docker compose exec app php bin/console app:acces:seed-demo-users
```

Connexion : <http://localhost:8080/connexion> ou `POST /api/login` (`{"email", "password"}`). Session expirée après 20 minutes d'inactivité ; 5 échecs de connexion en 15 minutes bloquent la connexion (429).

### Import de fichiers CSV (US-003)

Écran : <http://localhost:8080/imports> (dépôt, compte rendu, rejets par numéro de ligne). API : `POST /api/imports` (multipart : `fichier` + `type` parmi `collaborateurs`, `projets`, `temps`) et `GET /api/imports/{id}`, décrites dans le contrat OpenAPI. Un fichier rejoué met à jour sans doublon (clés d'unicité en base) ; une ligne en erreur est rejetée avec son numéro ; rien n'est supprimé. L'import écrit par les interfaces d'écriture des modules (`src/Projet/Write`, `src/Temps/Write`), pas dans leurs tables. L'import est réservé au directeur et vérifié côté serveur par la même politique que le reste (US-008). Limite (`shortcut:` dans le code) : trois types de fichiers sur treize.

### Staffing à huit semaines (US-013)

Écran : <http://localhost:8080/staffing> (les projets visibles) et `/staffing/{id}` (un projet) ; API : `GET /api/projets/{id}/staffing`, décrite dans le contrat OpenAPI. Huit semaines à partir de `REFERENCE_DATE`, le ferme et le provisoire distingués par un libellé, une bordure et une trame, le besoin non couvert calculé par `App\Pilotage\Staffing` (somme par profil de besoin − affecté, si positif ; le provisoire compte comme affecté). Un chef de projet ne voit que les équipes de ses projets, vérifié côté serveur par `StaffingService`. Un jour d'absence apparaît, jamais son motif : la table `absences` n'en porte aucun, et il ne faut pas en ajouter (NFR-007). Limite (`shortcut:` dans le code) : `/staffing` rend tous les projets visibles sur une page, sans filtre par site ni par profil.

### Saisie du reste à faire (US-011)

Écran : le formulaire et l'historique de la fiche projet (`/projets/{id}`), un composant Live (Symfony UX, ADR-02) qui enregistre et recalcule l'atterrissage, les marges et le statut sans recharger la page ; API : `PUT /api/projets/{id}/lots/{lot}/reste-a-faire` (`{"jours": 42.5, "valeur_precedente": 28}`), décrite dans le contrat OpenAPI. Les deux appellent `App\Web\Portfolio\RemainingWorkService` : mêmes droits (le chef de projet saisit sur ses projets, le directeur ajuste sur tous), mêmes refus en français, auteur et date pris côté serveur. Une valeur négative ou illisible répond 422 et ne change rien ; une saisie concurrente sur le même lot et la même date répond 409 et n'écrase rien. Règles détaillées dans `docs/03-donnees.md`. Limite (`shortcut:` dans le code) : le lot est un nom libre, il n'existe pas de table des lots.

## Configuration

Variables d'environnement lues par `compose.yaml` (liste et valeurs par défaut dans `.env.example`) :

| Variable | Défaut | Rôle |
| --- | --- | --- |
| `REFERENCE_DATE` | `2027-01-18` | Date de référence du jeu fictif, au format AAAA-MM-JJ. Jamais écrite dans le code : `REFERENCE_DATE=2027-02-01 docker compose up -d` suffit. |
| `APP_PORT` | `8080` | Port local de l'application. |
| `POSTGRES_USER`, `POSTGRES_DB` | `app` | Compte et base PostgreSQL. |
| `APP_SECRET` | généré | À fournir seulement pour garder les sessions entre redémarrages. Les composants Live signent leur état avec : `tests/bootstrap.php` en génère un si `docker compose exec` n'en a pas. |

## Tests et contrôles qualité

Toutes les commandes passent par Docker (`app` est le service Compose) :

```bash
docker compose exec app php bin/console doctrine:database:create --if-not-exists --env=test   # une fois
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction --env=test   # une fois
docker compose exec -e APP_ENV=test app php bin/phpunit         # tests, dont les tests de démarrage
docker compose exec app vendor/bin/php-cs-fixer fix --dry-run --diff   # style PER-CS 3.0
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G   # PHPStan, niveau maximal
docker compose exec app vendor/bin/deptrac analyse                     # dépendances entre modules
docker compose exec app php bin/console api:openapi:export --yaml      # contrat OpenAPI
```

L'intégration continue (`.github/workflows/ci.yml`) exécute les mêmes contrôles, mesure la couverture, et publie le contrat OpenAPI comme artefact. PHPStan n'admet **aucune liste d'erreurs tolérées** : `scripts/ci/no-tolerated-errors.sh` fait échouer la CI si un fichier de baseline, une clé `ignoreErrors` ou un `@phpstan-ignore` apparaît.

Le contrôle des dépendances (`deptrac.yaml`) déclare les sept modules (`src/Projet`, `Temps`, `Suivi`, `Pilotage`, `Integration`, `Assistance`, `Acces`) et le noyau `src/Shared`. Pilotage ne dépend que de `Shared` : ni Symfony, ni Doctrine, ni les entités des autres modules (les données lui parviennent en structures simples). Limite : il vérifie les dépendances entre classes, pas les requêtes SQL.

### Couverture

Cible : 90 % des branches sur le code de calcul, 90 % des lignes ailleurs (`docs/05-architecture.md`). La couverture est **toujours collectée par le SAPI CLI**, jamais dans FrankenPHP (pcov y est non supporté).

```bash
docker compose exec -e APP_ENV=test app php -d memory_limit=2G -d zend_extension=xdebug \
  -d xdebug.mode=coverage bin/phpunit --coverage-text --coverage-clover var/coverage/clover.xml --coverage-php var/coverage/coverage.php
docker compose exec app php scripts/ci/check-line-coverage.php var/coverage/clover.xml 90
docker compose exec app php scripts/ci/check-branch-coverage.php var/coverage/coverage.php src/Pilotage 90
```

Xdebug est installé dans l'image mais désactivé par défaut. `pathCoverage="true"` est activé dans `phpunit.xml.dist` : il fournit la couverture de branches et de chemins. La CI applique le seuil de 90 % des lignes sur l'ensemble (`scripts/ci/check-line-coverage.php`) et le seuil de 90 % des branches sur `src/Pilotage` (`scripts/ci/check-branch-coverage.php`, qui lit le rapport `--coverage-php`, le seul à garder les branches). Tant que Pilotage ne contient aucun fichier, ce second contrôle réussit en le disant (« ensemble vide ») ; il s'applique dès la première règle de calcul. `src/Migrations` est exclu de la mesure.

## Mise à jour des dépendances

Un passage hebdomadaire (`.github/workflows/veille.yml`, le lundi à 6 h UTC, ou à la demande depuis l'onglet Actions) relève les versions en retard et les avis de sécurité, puis ouvre **une seule issue** (étiquette `veille`) ou met à jour celle qui est ouverte (US-002, ADR-08). Il classe et explique ; il ne met jamais rien à jour lui-même. Le workflow ne tourne qu'une fois présent sur `main`.

1. **Lire l'issue.** Trois sections, dans cet ordre : *Avis de sécurité* (le plus critique en tête, quel que soit l'écart de version), *Mises à jour correctives*, *Montées majeures*. Chaque ligne donne la version actuelle, la disponible, la compatibilité avec PHP 8.6, la criticité et le risque de rupture. « Incompatible avec PHP 8.6 » ou « annonce non confirmée » : ne pas monter maintenant.
2. **Traiter dans l'ordre** : les avis d'abord, puis **une seule PR** pour toutes les mises à jour correctives, puis **une PR par montée majeure**. Une montée majeure ne se relit pas au milieu d'une dizaine d'autres.
3. **Appliquer**, dans Docker : `docker compose exec app composer update vendor/paquet …` (modifier d'abord la contrainte de `composer.json` si l'issue l'indique) ; pour l'image, changer `FRANKENPHP_TAG` dans le `Dockerfile` puis `docker compose build`.
4. **Vérifier** : les quatre contrôles de « Tests et contrôles qualité » doivent rester propres, et `docker compose exec app composer audit` ne doit plus rien signaler.
5. **Refermer** l'issue à la main une fois tout traité : le passage suivant en rouvre une nouvelle s'il reste quelque chose. Si rien n'est à signaler, il n'ouvre ni ne modifie rien.

**Avis de sécurité critique, hors passage planifié.** Ne pas attendre le lundi : lancer le workflow à la demande (Actions → *Veille des versions* → *Run workflow*) ou, en local, `docker compose exec -T app bash Tools/veille/releve.sh | docker compose exec -T app php Tools/veille/analyse.php`. Corriger dans une PR dédiée, avec le seul changement nécessaire, et vérifier comme à l'étape 4. S'il n'existe pas de version corrigée, le noter dans l'issue et décider de l'atténuation (désactiver la fonction, restreindre l'accès) avant de la rouvrir au passage suivant.

Le relevé (`Tools/veille/releve.sh`) et l'analyse (`Tools/veille/analyse.php`) sont deux étapes séparées : l'analyse est testée sur des relevés figés, sans réseau (`tests/Veille/`).

## Limites constatées

Mesurées le 24 décembre 2026 sur `dunglas/frankenphp:1.14.2-php8.6.1-trixie` :

- **Extensions PHP absentes de l'image de base** : `intl`, `mbstring`, `pdo_pgsql`, `zip`. Le `Dockerfile` les compile avec `install-php-extensions` (la construction est plus longue). Le reste de ce que demandent Symfony, Doctrine et API Platform (`ctype`, `iconv`, `pdo`, `opcache`, `sodium`, `xml`…) est présent. `apcu` n'est pas installé : non requis pour l'instant.
- **Xdebug** : aucune version stable ne supporte PHP 8.6. La 3.5.3 refuse de se configurer (`Need a PHP version >= 8.0.0 and < 8.6.0`). Seule la préversion `3.6.0alpha1` fonctionne ; elle est compilée depuis ses sources dans le `Dockerfile` (l'image PHP 8.6 n'embarque plus PEAR, donc `install-php-extensions xdebug` échoue). La couverture de branches et de chemins fonctionne avec elle. Dès qu'une 3.6 stable paraît, changer `XDEBUG_REF` dans le `Dockerfile`. **Repli** si la préversion pose problème : retirer `pathCoverage` de `phpunit.xml.dist` pour ne mesurer que les lignes, et abandonner le seuil de branches.
- **PHP CS Fixer** 3.95 ne supporte officiellement PHP que jusqu'à 8.5 : `.php-cs-fixer.dist.php` autorise l'exécution sur 8.6 (`shortcut:` à retirer dès la prise en charge).
- La mémoire nécessaire à la couverture avec chemins dépasse la limite par défaut (256 Mo) : d'où `-d memory_limit=2G`.

## Démarrer le travail avec Claude Code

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
