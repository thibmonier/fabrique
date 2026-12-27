# Audit Docker — sprint 4

Étape 6 de l'ordre de travail d'un écran (`docs/04-design-system.md`). Audit du 27/12/2026, après l'audit technique (`audit.md`), avant la revue et la rétrospective.

| | |
| --- | --- |
| Périmètre | `Dockerfile`, `compose.yaml`, `.dockerignore`, `docker/`, `.github/workflows/ci.yml` et `veille.yml` (la part Docker uniquement), images et volumes locaux |
| Commit | `0fb2d1d` plus les fichiers modifiés non commités déjà signalés par `audit.md`. `Dockerfile`, `compose.yaml` et `.dockerignore` sont **inchangés** depuis leur dernier commit (`git status`) |
| Plateforme des mesures | Docker Desktop **arm64** (macOS). La CI tourne en amd64 : les tailles et durées locales ne se transposent pas telles quelles |
| Étiquettes créées par l'audit | `fabrique-audit-docker:dev`, `fabrique-audit-docker:prod`, `fabrique-audit-docker:prod-clean`. Aucune étiquette existante touchée, la pile `app` + `database` n'a pas été arrêtée ni reconstruite. Conteneurs et réseau d'essai (`fabrique-audit-docker-*`) supprimés après usage |
| Secrets | Aucun fichier de secret lu. La valeur d'aucun secret n'apparaît ici |

## Score global : 60/100

| Axe | Score | Résumé |
| --- | --- | --- |
| Dockerfile | **13/25** | Étages et ordre des couches propres côté `base`/`dev`. L'étage `prod` ne produit pas une image qui fonctionne depuis un dépôt propre (B1) |
| Compose et orchestration | **17/25** | Pile locale saine (healthchecks, `depends_on: service_healthy`, base non publiée). Aucune parité avec la production, CI hors Compose |
| Images et cache | **15/25** | Le cache de la CI fonctionne (31 s à chaud). Chromium pèse 736 Mo dans l'unique image de développement ; l'image `prod` embarque ce qui ne devrait pas y être |
| Sécurité | **15/25** | Processus **root** dans les deux étages, `.env*` copiés dans l'image `prod`, aucune CVE corrigeable, aucun secret détecté |

Barème appliqué : celui de la demande, ajusté. Détail des retraits à la fin de chaque axe.

**Constats : 1 bloquant, 5 majeurs, 8 mineurs.**

## Réponse à la question de la CI (la part Docker)

La CI est passée de 8 min à 1 h 19. **Docker n'y est pour rien.** Mesures tirées des journaux de la CI (`gh run view`), pas d'une hypothèse :

| Exécution | Setup buildx | Construction de l'image | PostgreSQL | `composer install` | **Tests et couverture** |
| --- | --- | --- | --- | --- | --- |
| `52082494418` (main, sprint 4) | 12 s | **31 s** (tout `CACHED`) | 26 s | 11 s | **4 736 s** (78 min 56 s) |
| `51985251839` (branche, 26/12) | 10 s | 34 s | 14 s | 11 s | 1 399 s |
| `51977611063` (main, 26/12) | 9 s | 23 s | 13 s | 9 s | 1 223 s |

- Part Docker (buildx + construction + PostgreSQL) : 69 s sur 4 837 s, soit **1,4 %**. Même en la supprimant, la CI durerait 1 h 18.
- Construction à froid (cache GHA absent) : **2 min 14 s** (premier passage, 24/12) et **2 min 47 s** (passage sur `main` après changement du `Dockerfile`). Elle ne se produit que sur un échec de cache.
- Démarrage d'un `docker run --rm` de l'image de développement : **0,37 à 0,43 s** (4 mesures). Une quinzaine de `docker run` par exécution : environ 6 s.
- Détail de la construction à chaud : le cache est bien importé (`importing cache manifest from gha`), 10 couches sur 10 `CACHED`. Les 31 s sont presque tout de l'**export OCI de l'image (25 s)** puis son import dans le démon : on paie le poids de l'image (2 Go) à chaque emploi, pas sa construction.
- Cache GHA : environ 1,19 Go utilisés (limite de dépôt : 10 Go). Pas de pression.

**Ce que ça donne pour US-038** (questions ouvertes de la story) :

1. *« Accepte-t-on de dupliquer l'image entre emplois ? »* Oui. Dupliquer coûte environ 31 s par emploi, en parallèle, donc rien en durée totale. Le cache GHA est déjà partagé (les branches retombent sur celui de `main`). Un registre (`ghcr.io`, étiquette = SHA, `GITHUB_TOKEN` avec `packages: write`) ne gagnerait que sur l'export OCI : au mieux 15 à 20 s par emploi, **gain non mesuré**, contre une complexité réelle (permissions, nettoyage des étiquettes, PR de forks). À ne pas faire avant que la CI parallèle soit mesurée.
2. *Séparer les outils de couverture* : Xdebug pèse **2,3 Mo** (`COPY --from=xdebug-build`, `docker history`). Séparer l'extension ne gagne rien. Ce qui pèse est Chromium (voir M1) : les emplois de style, PHPStan, Deptrac et OpenAPI n'en ont pas besoin. Gain estimé 9 s par emploi (proportion du poids sur l'export de 25 s), **estimation, non mesurée**.
3. Les 98 % du temps sont dans l'étape de tests : c'est la couverture de chemins sous Xdebug, hors périmètre de cet audit. Le seul levier Docker réel est de ne pas rejouer la couverture sur les changements qui n'ont pas besoin d'image (US-038, scénario « documentation seule » : « sans avoir construit l'image »). Le coût évité est de 69 s, pas de 78 min.

## Ce que j'ai vérifié sur les mesures de la demande

| Affirmation | Verdict | Mesure |
| --- | --- | --- |
| `FRANKENPHP_TAG=1.14.2-php8.6.1-trixie`, `FROM … AS base` | Confirmé | `Dockerfile:4`, `:8`. Le journal de CI montre la résolution `…@sha256:34a37bfc…` : le tag est épinglé, pas le condensat |
| `dunglas/frankenphp:1-php8.5-bookworm` résiduelle | **Confirmé** : aucun fichier du projet ne la cite (`grep` hors `vendor`, `.git`, `var` : seulement la documentation du plugin `.bear-craft`), aucun conteneur ne l'utilise (`docker ps -a --filter ancestor=…` vide), 857 Mo, créée en amont le 24/12 17:05. Qui l'a tirée, je ne peux pas le dire : pas du `Dockerfile` actuel | 
| `fabrique-dev` ≈ 2 Go | **Infirmé pour l'étiquette, confirmé pour l'image qui tourne.** `fabrique-dev:latest` pèse **975 Mo** (construite le 24/12 à 11:14, avant l'ajout de Chromium, commit `c5f25b4` à 16:01). Les 2 Go sont `fabrique-app:latest` (celle de Compose, 24/12 14:57), `agent-*-app` et ce que construit la CI. **L'étiquette locale `fabrique-dev` n'est donc plus ce que la CI construit** |
| Écart 2 Go / 989 Mo inexpliqué | **Expliqué : Chromium** | `docker history` : couche `apt-get install git unzip chromium chromium-driver` = **775 Mo** dans `fabrique-app`, contre **39,1 Mo** (git + unzip seuls) dans `fabrique-dev` ancienne. Delta Chromium + pilote + dépendances = **736 Mo**. Xdebug 2,31 Mo, Composer 3,85 Mo. Plus gros paquets installés (`dpkg-query`) : chromium 302 Mo, libllvm19 120 Mo, chromium-common 86 Mo, mesa 34 Mo ; `/usr/lib/chromium` 400 Mo. Le reste du poids est la base amont : 849 Mo dont une couche de **355 Mo de chaîne de compilation** (`PHPIZE_DEPS`) |
| `docker images` non additif | Confirmé | `docker system df -v` : `fabrique-prod` = 989 Mo dont **913,5 Mo partagés** avec la base et **75 Mo propres**. `fabrique-app` : 26 ko propres (mêmes couches que `fabrique-audit-docker:dev`, même contenu, 1 997 665 504 o contre 1 997 665 392 o) |
| Cache 26,72 Go | **Normal pour l'hôte, pas un défaut de mutualisation de Fabrique** : voir M7 |
| Volumes vivants `fabrique_database`, `fabrique_vendor` | Confirmé : 150 Mo et 275 Mo, 1 lien chacun. `compose.yaml:45-47` n'en déclare que deux. Voir m6 pour les volumes `agent-af6e…` |
| CI : `fabrique-dev` pour chaque commande | Confirmé (`ci.yml:25,28`, `veille.yml:30`) |

## Constats

Effort : S < 1 h, M < 4 h, L plus.

### Bloquant

**B1 — L'étage `prod` ne produit pas une application qui marche depuis un dépôt propre.** `Dockerfile:48-54`.
Mesure : `git archive HEAD | docker build --target prod` (étiquette `fabrique-audit-docker:prod-clean`), migrations jouées sur un PostgreSQL d'essai, conteneur démarré en `APP_ENV=prod` : `/sante` répond **200**, `/connexion` répond **500** (journal : `The "@hotwired/stimulus" vendor asset is missing. Try running the "php bin/console importmap:install" command`, `_shell.html.twig` ligne 17). Cause : `public/assets/` et `assets/vendor/` sont ignorés par Git (`.gitignore:44`) et le `Dockerfile` n'exécute jamais `importmap:install`, `asset-map:compile` ni `cache:warmup` (`--no-scripts`, ligne 53). L'image `fabrique-prod` locale marche seulement parce que `COPY . /app` y a embarqué les artefacts compilés **de la machine du développeur** (`public/assets` présent dans l'image, 5,4 Mo de `public`). Le `/sante` seul ne le voit pas, et le `HEALTHCHECK` de l'image (voir M5) non plus.
Pourquoi bloquant : `docs/05-architecture.md:183` promet « Démonstration : même image ». Aucune étape de la CI ne construit l'étage `prod` ni ne l'appelle : c'est la raison pour laquelle personne ne l'a vu. Reproduit : une image `prod` construite par la CI serait inutilisable.
Correction : compiler les actifs et réchauffer le cache dans l'étage `prod` ; ajouter à la CI un emploi qui construit `prod` depuis la copie propre, joue les migrations sur un PostgreSQL jetable et vérifie `/sante` **et** `/connexion` (+ un actif). Effort : M. Modifier `docs/05` d'abord (règle 3).

### Majeurs

**M1 — Chromium (736 Mo) fait partie de l'unique image servant tous les emplois.** `Dockerfile:41`. Mesure ci-dessus. Il sert aux seuls tests Panther. Style, PHPStan, Deptrac, OpenAPI, veille n'en ont pas l'usage (`veille.yml` construit pourtant la même cible, `veille.yml:33`). Proposition : un étage `browser` (`FROM dev`) ajoutant Chromium, et `dev` réduit à Composer + git + Xdebug. Effet réel : poids de l'image (2,0 Go → ≈1,26 Go), export OCI plus court (≈9 s par emploi, estimé). Effort : M. Priorité à régler **avec** US-038, pas avant : le gain de temps est petit.

**M2 — Processus root dans `dev` et `prod`.** Aucune instruction `USER` (`Dockerfile`), `docker image inspect` → `Config.User` vide, `/proc/1/status` d'un conteneur `prod` : `Uid: 0`. `COMPOSER_ALLOW_SUPERUSER=1` reste dans l'environnement de `prod` (`Dockerfile:51`). Le barème retire 5 en production. FrankenPHP peut tourner sans privilèges (port > 1024 ou `setcap` déjà présent dans la base, `/data` et `/config` à rendre inscriptibles). Effort : M. Le mode `dev` en root avec montage de dossier est un raccourci acceptable sur macOS ; sous Linux, les fichiers créés (`var/`) deviennent propriété de root sur le poste (non vérifié ici).

**M3 — `COPY . /app` embarque ce qui n'a rien à faire dans l'image `prod`.** `Dockerfile:52`, `.dockerignore` (9 lignes). Contenu constaté dans `fabrique-prod` : `.env`, `.env.dev`, `.env.test` (fichiers locaux, hors Git : `git ls-files` ne retourne que `.env.example`), `tests/` (840 Ko), `scripts/`, `.github/`, `.phpunit.cache`, `.deptrac.cache`, `.php-cs-fixer.cache`, `Dockerfile`, `compose.yaml`, `README.md`, `AGENTS.md`, `CLAUDE.md`, `phpunit.xml.dist`, `phpstan.neon`, `deptrac.yaml`, plus `public/assets` et `assets/vendor` de l'hôte (cause de B1). Je n'ai **pas lu** le contenu de `.env` (lecture refusée par le mode automatique, non contournée) : je ne peux pas dire s'il contient un secret. L'analyse de secrets de Trivy sur les couches n'en a trouvé aucun (0 résultat, `prod` et `dev`) ; ça ne prouve pas leur absence. Correction : `.dockerignore` par liste blanche (ne copier que `bin config data public src templates assets importmap.php composer.* symfony.lock`). Effort : S. Barème : `.dockerignore` incomplet −2, secret potentiel non écarté.

**M4 — La production n'a jamais été configurée comme telle.** `docker/php.ini` ne contient que `memory_limit` et `expose_php`. Le `php -i` d'un conteneur `prod` donne : `zend.assertions=1`, `display_errors=STDOUT`, `opcache.validate_timestamps=1`, pas de préchargement, pas de `php.ini-production` (`/usr/local/etc/php/php.ini` absent). `var/cache/prod` est construit à la première requête et exige donc `/app/var` inscriptible (root, voir M2). En-têtes de sécurité : **présents et corrects** sur toutes les réponses (CSP avec nonce, HSTS, COOP/COEP/CORP, `Permissions-Policy`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`), `Server` toujours exposé. Correction : un `php.ini` de production (assertions à −1, `display_errors=0`, `validate_timestamps=0`) copié dans l'étage `prod` seulement. Effort : S.

**M5 — Le seul `HEALTHCHECK` de l'image est celui de l'amont et il ne teste pas l'application.** `docker image inspect` : `curl -f http://localhost:2019/metrics` (API d'administration de Caddy). Ce contrôle ne passe pas par PHP : il prouve que Caddy répond, pas l'application (observé : `healthy` sur l'image `prod` locale ; je n'ai pas laissé l'image `prod-clean`, dont `/connexion` répond 500, atteindre l'état de santé, donc le cas n'est pas démontré, il découle du test lui-même). Compose le remplace pour `app` seulement (`compose.yaml:23-28`, `/sante`) : la production n'a rien d'équivalent. Correction : un `HEALTHCHECK` dans l'étage `prod` sur `/sante`. Effort : S. Barème : −2.

### Mineurs

- **m1 — Aucune image épinglée par condensat** (`Dockerfile:4,8,34,50`, `compose.yaml:31`). `dunglas/frankenphp` par tag exact, `composer:2.11`, `postgres:18-alpine` (mineure flottante), `# syntax=docker/dockerfile:1` (flottant). `install-php-extensions` et `apt-get` non épinglés (hadolint `DL3008`, lignes 27 et 41 ; `DL3003`, ligne 27 : `cd` dans un `RUN`). Xdebug par tag Git (`3.6.0alpha1`, préversion, assumé dans le README « Limites constatées »). La veille hebdomadaire (`veille.yml`) surveille déjà l'étiquette, ce qui atténue. Barème −3. Effort : S, avec une mise à jour automatique des condensats.
- **m2 — `COPY . /app` avant `composer install` : tout changement de code relance l'installation** (`Dockerfile:52-53`). Mesure : construction `prod` 9,7 s dont 5,6 s de Composer. Peu coûteux ici (42 Mo de vendor), mais le motif standard (`COPY composer.json composer.lock`, installer, puis copier) est gratuit. Barème −2. Effort : S.
- **m3 — Couche inutile dans `prod`** : Composer est copié (3,85 Mo, `Dockerfile:50`) puis supprimé dans une couche suivante (`:54`) : les octets restent dans l'image. Utiliser un étage intermédiaire ou monter Composer le temps du `RUN`. Barème −2. Effort : S.
- **m4 — La CI n'utilise pas Compose** : `RUN` et `RUN_DEV` (`ci.yml:25,28`) recopient `DATABASE_URL`, `APP_SECRET`, `APP_ENV`, `APP_DEBUG` de `compose.yaml:11-16`. Le commentaire du fichier reconnaît déjà une dérive passée. Faible risque tant que ça reste à deux endroits. Effort : M si on veut l'unifier ; ne rien faire est défendable.
- **m5 — PostgreSQL tiré de Docker Hub à chaque exécution, sans authentification** (`ci.yml:47`, 13 à 26 s). Risque de limite de débit, et durée variable. Effort : S (miroir `ghcr.io` ou `services:`).
- **m6 — Résidus locaux, décision du Product Owner** (rien n'a été supprimé) : volumes `agent-af6e5152ca61db866_database` (75 Mo) et `agent-af6e5152ca61db866_vendor` (270 Mo), 0 lien, issus d'un worktree d'agent ; images `agent-af6e5152ca61db866-app`, `agent-a5e7a3271c8de6bfd-app`, `agent-ad55c788796cc8925-app` (couches partagées, peu de disque réel), `fabrique-dev` et `fabrique-prod` périmées (24/12, avant Chromium) ; images sans étiquette `dunglas/frankenphp:<none>` (dont 4,6 Go et 894 Mo, 9 jours) ; la `1-php8.5-bookworm` de la question. Les deux volumes vivants sont corrects.
- **m7 — Le volume `vendor` masque le `vendor` de l'image de développement** (`compose.yaml:19`) : le premier démarrage lance `composer install` (`docker/entrypoint.sh`), ensuite le volume est autonome et peut diverger de `composer.lock`. Choix voulu pour la vitesse sur macOS ; à connaître.
- **m8 — `PANTHER_NO_SANDBOX=1`** (`Dockerfile:44`) désactive le bac à sable de Chromium. Acceptable : étage de développement seulement, conteneur jetable, aucune page externe chargée (non vérifié sur les tests Panther).

## Cache de construction : 26,72 Go

- `docker buildx du --verbose` : **186 enregistrements**, 16,89 Go « partagés » et 9,83 Go privés, 0 actif. Le cache est celui de **tout l'hôte**, pas du projet. Attribution par description (méthode grossière, voir « Non vérifié ») : environ **1,5 Go** concernent Fabrique (FrankenPHP, Xdebug, Chromium, `install-php-extensions`, `docker/*`), l'essentiel du reste vient d'autres projets (étapes du SDK Flutter à elles seules : 3,87 Go ×2, 3,82 Go, 1,75 Go ×2, 1,53 Go…).
- Mes deux constructions (`dev`, `prod`) : toutes les couches `CACHED`, 3 s et 9,7 s. Côté Fabrique le cache est bien mutualisé : les étages `base`, `xdebug-build`, `dev` partagent leurs couches, l'étage `prod` ne recalcule que sa copie et Composer.
- Réponse à « normal ou signe d'un défaut ? » : **normal pour cet hôte, sans rapport avec la façon de construire Fabrique**. Le fait que tout soit « de moins de 7 jours » vient de ce que BuildKit met à jour la date de dernière utilisation à chaque réutilisation, et que d'autres projets construisent en continu. `docker builder prune --filter until=168h` à `0B` est donc cohérent. La purge reste une décision du Product Owner ; une purge ciblée (`--filter` sur un type d'enregistrement ou `--keep-storage`) évitera de perdre le cache chaud de Fabrique, dont la reconstruction coûte 2 à 3 minutes en CI et environ autant en local.

## Sécurité des images (Trivy 0.76.2, base de vulnérabilités du **18/12/2026**)

| Image | CRITICAL | HIGH | Dont corrigeables | Secrets |
| --- | --- | --- | --- | --- |
| `prod` (Debian 13.8) | 2 | 97 | **0** | 0 |
| `dev` | 2 | 140 | 0 | 0 |

- Critiques : `libxml2` (déni de service, CVE-2026-6653) et `linux-libc-dev` (en-têtes du noyau, CVE-2026-143060, sans effet à l'exécution dans un conteneur). Statut « affected » : **aucun correctif publié** pour l'un ni l'autre. `apt list --upgradable` : rien à mettre à jour dans `prod`. Il n'y a donc **rien d'actionnable** aujourd'hui ; ce qui compte est de ne pas perdre le suivi (la veille hebdomadaire existe).
- L'étage `dev` ajoute 4 HIGH propres à Chromium. Sans exposition : développement et CI.
- L'image `prod` embarque `gcc` et `make` (la couche amont de 355 Mo, `PHPIZE_DEPS`) : surface d'attaque inutile à l'exécution. La variante `1.14.2-php8.6.1-alpine` pèse **279 Mo** (image locale) contre 849 Mo ; **compatibilité non éprouvée** (musl, `intl`, `pdo_pgsql`). Piste, pas recommandation.
- Pas de `cap_drop`, de système de fichiers en lecture seule ni de `no-new-privileges` dans `compose.yaml` ; sans objet tant que la production n'existe pas.
- `docker/entrypoint.sh` génère `APP_SECRET` s'il manque (aléatoire, éphémère) : aucun secret dans l'image ni dans `compose.yaml`. Base en `trust` documentée, port non publié (`docker inspect` : seul 8080 → 80 de `app`).

## Retraits du barème

| Axe | Retrait | Motif |
| --- | --- | --- |
| Dockerfile (25) | −3 −2 −5 −2 | Aucune image épinglée (m1) ; cache invalidé trop tôt (m2) ; `prod` non fonctionnel depuis un dépôt propre (B1) ; `php.ini` de production absent (M4) |
| Compose (25) | −4 −2 −2 | Aucune configuration de production (pas de fichier Compose ni de `HEALTHCHECK` de l'image, M5) ; CI hors Compose et variables dupliquées (m4) ; volume `vendor` / pas de limites ni de redémarrage (m7) |
| Images et cache (25) | −4 −3 −2 −1 | Chromium dans l'image commune (M1) ; chaîne de compilation de la base en `prod` ; `.dockerignore` incomplet (M3) ; couche Composer inutile (m3) |
| Sécurité (25) | −5 −2 −2 −1 | Root en production (M2) ; `.env*` dans l'image, contenu non vérifié (M3) ; aucun durcissement d'exécution ; Chromium sans bac à sable (m8) |

## Plan d'action, dans l'ordre

1. **B1** : spécification (`docs/05`) d'abord, puis étage `prod` qui compile les actifs et réchauffe le cache, et emploi de CI qui le construit depuis une copie propre et vérifie `/sante` + `/connexion`. Sans ça, rien d'autre sur la production ne se vérifie.
2. **M3** : `.dockerignore` en liste blanche (rapide, supprime la cause de B1 « ça marche chez moi »).
3. **M2, M4, M5** : utilisateur non privilégié, `php.ini` de production, `HEALTHCHECK` applicatif. Les tester avec l'emploi de l'étape 1.
4. **US-038** : paralléliser sans registre, `cache-from: type=gha` dans chaque emploi ; mesurer ensuite avant de décider d'un registre. Réserver à l'emploi de tests le démarrage PostgreSQL si c'est le seul à en avoir besoin (à vérifier : non fait ici).
5. **M1** : séparer l'étage `browser` quand les emplois parallèles existent (le gain n'apparaît qu'alors).
6. **m1, m2, m3** : condensats, ordre des couches, étage Composer jetable (un seul lot, une heure).
7. **Décisions du Product Owner, sans urgence** : résidus de m6, purge ciblée du cache hôte (jamais globale).

## Non vérifié

- **Contenu de `.env`, `.env.dev`** : lecture refusée (règle de lecture des fichiers d'environnement, non contournée). Je sais seulement que ces fichiers sont dans l'image `prod` locale.
- **Construction à froid** : non rejouée localement (elle aurait créé plusieurs Go de cache que je n'ai pas le droit de purger). Les 2 min 14 s et 2 min 47 s viennent de la CI.
- **amd64** : toutes mes mesures locales sont arm64. Tailles, durées et CVE peuvent différer sur le runner.
- **Registre** : aucun envoi ni tirage mesuré. Les « 15 à 20 s » et « 9 s » sont des estimations par proportion.
- **Trivy** : base de vulnérabilités vieille de 9 jours (aucun accès réseau pour la rafraîchir, `--skip-db-update`).
- **Attribution du cache** par expressions régulières sur les descriptions : une partie des enregistrements n'a pas de description et n'est attribuée à personne ; les doubles comptages entre enregistrements partagés sont possibles.
- **`HealthController`** : non lu, je ne sais pas si `/sante` interroge la base. Un conteneur `prod` sans base m'a donné 500 sur `/sante` et `/connexion`, donc au moins la connexion de session ; avec une base, `/sante` répond 200.
- **Pas de test de charge, de mémoire, de redémarrage**, ni de `docker compose up --build` complet (la pile du Product Owner ne devait pas être reconstruite).
- **Sous Linux** : propriété des fichiers créés par un conteneur root sur un montage, non vérifiée (macOS ici).
- **Commande refusée par le mode automatique** : `grep` des noms de variables dans `.env`/`.env.dev`. Je ne l'ai pas contournée.

## Pour nettoyer ce que l'audit a créé

`docker rmi fabrique-audit-docker:dev fabrique-audit-docker:prod fabrique-audit-docker:prod-clean` (ne retire que mes étiquettes ; `dev` partage toutes ses couches avec `fabrique-app`, `prod` et `prod-clean` ajoutent chacun environ 100 Mo).
