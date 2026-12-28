# Architecture

Une application unique découpée en modules, exposée par une API, déployée dans une image Docker.

## Pile technique

| Composant | Choix | À vérifier au démarrage |
| --- | --- | --- |
| Framework | Symfony 8.2 | Dernière version corrective |
| Langage | PHP 8.6 | Compatibilité de chaque dépendance ; repli sur PHP 8.5 si l'une bloque |
| Serveur | FrankenPHP avec Caddy | Extensions disponibles pour PHP 8.6 |
| API | API Platform 5 | Compatibilité avec PHP 8.6 |
| Base de données | PostgreSQL | Sert aussi aux files et au cache |
| Interface | Twig, Stimulus, Live Components | Voir ADR-02 |
| Assets | AssetMapper, sans Node ni étape de construction | Importmap servie avec un nonce ; polyfill désactivé, la CSP l'interdit |
| Icônes | Symfony UX Icons, jeu Lucide (ISC) importé dans `assets/icons/` | Jamais de tracé écrit à la main |
| Graphiques | SVG écrit par le serveur en Twig, sans bibliothèque ni script | Voir ADR-06, amendé le 27/12/2026 |
| Traitements asynchrones | Messenger et Scheduler | Transport en base au départ |
| Tests | PHPUnit ; Panther pilote un vrai navigateur sur les parcours principaux | Chromium dans l'image de développement seulement |
| Qualité | PHPStan au niveau maximal, style PER-CS 3.0, contrôle des dépendances entre modules | Sans liste d'erreurs tolérées : le code est neuf. S'applique à `src/` et `tests/` ; voir « Scripts d'accompagnement » |
| Démonstration | Railway ou équivalent | Données fictives seulement |

Ces versions datent de décembre 2026. Les vérifier avant de figer le `composer.json`.

### Scripts d'accompagnement

`scripts/` et `Tools/` ne font pas partie de l'application : ce sont des scripts autonomes
qui l'accompagnent — contrôles de CI, outil de veille. Décision du Product Owner du
26/12/2026 : leur appliquer les mêmes contraintes que l'application n'est pas justifié.

| Contrainte | S'applique | Pourquoi |
| --- | --- | --- |
| Style PER-CS 3.0 | **Oui** | Même langage, même lisibilité ; `php-cs-fixer` les couvre déjà |
| PHPStan au niveau maximal | Non | Ce sont des scripts procéduraux, sans les types ni l'architecture de l'application |
| Dépendances entre modules (Deptrac) | Non | Ils n'appartiennent à aucun module |
| Couverture de tests | Non | Leur vérification est leur propre exécution en CI |

Ils restent soumis aux règles qui protègent le dépôt : aucune donnée réelle, aucun secret.
Un script qui porterait une règle de calcul n'aurait rien à faire là : une règle de calcul
vit dans `src/Pilotage`, et nulle part ailleurs.

## Décisions et code : les deux liens obligatoires

**Règles du 27 décembre 2026** (rétrospective du sprint 4, action 4). `US-036` a livré un
SVG serveur que `ADR-06` écartait en toutes lettres, sans que rien le signale : aucun lien
mécanique ne reliait une décision à son code. Les deux règles ci-dessous le créent. Elles
seront contrôlées par `scripts/ci/check-decision-coherence.php`.

### Tout paquet déclaré

Tout paquet de `composer.json`, sous `require` comme sous `require-dev`, est nommé par son
nom complet (`éditeur/paquet`) dans ce document ou dans un fichier de `docs/adr/`. Sinon il
n'a pas été décidé. `php` et les extensions `ext-*` relèvent de la plateforme et sont hors
périmètre. Un ADR au statut « remplacé par » nomme ce qui le remplace.

Paquets déclarés au 28 décembre 2026 (noms lus dans `composer.json`, licences dans
`composer.lock`) :

| Rôle | Paquets | Licence |
| --- | --- | --- |
| API | `api-platform/symfony`, `api-platform/doctrine-orm` | MIT |
| Persistance | `doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle` | MIT |
| Socle Symfony | `symfony/framework-bundle`, `symfony/runtime`, `symfony/flex`, `symfony/console`, `symfony/dotenv`, `symfony/yaml` | MIT |
| Sécurité | `symfony/security-bundle`, `symfony/rate-limiter` | MIT |
| Interface et assets | `symfony/twig-bundle`, `symfony/stimulus-bundle`, `symfony/ux-live-component`, `symfony/ux-icons`, `symfony/asset-mapper` | MIT |
| Tests (développement) | `symfony/panther`, `symfony/browser-kit`, `symfony/css-selector` | MIT |
| Tests (développement) | `phpunit/phpunit` | BSD-3-Clause |
| Qualité (développement) | `phpstan/phpstan`, `phpstan/phpstan-doctrine`, `phpstan/phpstan-phpunit`, `phpstan/phpstan-symfony`, `friendsofphp/php-cs-fixer`, `deptrac/deptrac` | MIT |
| Veille des versions (développement) | `composer/semver` | MIT |

### Le champ « Décisions applicables » des stories

Toute story au statut `ready-for-dev` ou au-delà (statut lu dans `.bmad/sprint-status.yaml`)
porte une section de ce nom. Elle cite chaque ADR et chaque ligne de ce document qui
contraignent la story, **mot pour mot**, sans résumer :

```markdown
## Décisions applicables

| Source | Ligne citée |
| --- | --- |
| `docs/adr/ADR-06-bibliotheque-de-graphiques.md:<ligne>` | « <texte exact de la ligne> » |
| `docs/05-architecture.md:<ligne>` | « <texte exact de la ligne> » |
```

Une story que rien ne contraint écrit « Aucune » suivi de la raison : un champ vide ou
absent n'est pas une réponse.

### Ce que ces règles n'attrapent pas

- **Une décision respectée à la lettre et vidée de son sens.** Un paquet nommé peut servir à
  autre chose que ce qui a été décidé, et une ligne citée exactement peut être contournée
  par le code.
- L'inverse d'un paquet non déclaré : une décision qui n'est suivie par aucun code. `ADR-06`
  nommait une bibliothèque jamais installée.
- Ce qui ne passe pas par `composer.json` : bibliothèques de l'`importmap`, image de base,
  actions d'intégration continue, dépendances transitives, code écrit à la main.
- La pertinence des citations : le contrôle voit qu'un champ existe, la revue seule voit
  qu'un ADR manque.

## Modules

| Module | Responsabilité | Dépend de |
| --- | --- | --- |
| Projet | Projets, lots, jalons, échéances, reste à faire | |
| Temps | Collaborateurs, temps, affectations, besoins, absences | Projet, par identifiant |
| Suivi | Points hebdomadaires, notes, arbitrages | Projet, par identifiant |
| Finance | Coût journalier par profil, CA mensuel | Temps, par identifiant de profil |
| Pilotage | Calculs, seuils, statuts, alertes, dashboards | Partagé seulement ; il lit les données des autres modules par structures simples, jamais par leurs entités |
| Intégration | Imports, correspondances, anomalies | Interfaces d'écriture des autres modules |
| Assistance | Accès à l'IA, remplacement des noms, journal, plafond | Pilotage et Suivi, en lecture |
| Accès | Utilisateurs, rôles, journal | |

Deux couches techniques complètent les huit modules métier. Elles ne portent
aucune règle de gestion :

| Couche | Responsabilité | Dépend de |
| --- | --- | --- |
| Partagé (`Shared`) | Valeurs et types communs à plusieurs modules, en PHP pur | Rien |
| Web | Contrôleurs HTTP, gabarits, points d'entrée | Tous les modules |

Règles :

- Les calculs sont du PHP pur, sans base de données ni framework. Ils se testent en quelques millisecondes.
- **Pilotage ne dépend que de Partagé.** Il lit les autres modules par des structures simples qu'on lui passe, jamais par leurs entités : c'est la seule façon de tenir la règle précédente, puisque les autres modules portent la persistance. Le contrôle des dépendances le vérifie.
- **Le coût journalier par profil est la donnée la plus sensible du prototype.** Elle appartient à Finance, elle est réservée au directeur, et le filtrage s'applique jusque dans le détail des calculs qui l'utilisent.
- Un module n'écrit jamais dans les tables d'un autre.
- Pas de couche ajoutée « au cas où » : une abstraction existe si deux implémentations existent ou si un test l'exige.

## API

- Contrat OpenAPI généré et vérifié en intégration continue. Le contrat de référence est
  commité dans `docs/openapi.yaml` : la CI le régénère à chaque exécution et le compare,
  et toute divergence fait échouer l'étape, avec le diff dans la sortie. Pour mettre le
  contrat à jour après un changement voulu de l'API :
  `docker compose exec app php bin/console api:openapi:export --yaml --output=docs/openapi.yaml`,
  puis commiter le fichier. La génération est déterministe (aucun horodatage, aucun
  identifiant aléatoire, mêmes octets d'une exécution et d'un environnement à l'autre),
  sans quoi cette étape échouerait sur des branches propres.
- Mêmes règles et mêmes droits que l'interface.
- Pagination et filtres sur toutes les listes.
- Un champ interdit au profil est absent de la réponse, pas mis à `null`.
- Erreurs au format standard, avec un message en français utilisable à l'écran.

**Couverture des critères d'acceptation.** La CI vérifie aussi que chaque scénario
d'acceptation des stories du sprint courant est revendiqué par au moins une tâche
(`scripts/ci/check-task-coverage.php`). Chaque fiche de tâche porte une section
« Scénarios d'acceptation couverts » qui nomme les scénarios qu'elle traite ; l'étape
échoue en listant ceux qu'aucune tâche ne nomme. La porte Sprint Ready vérifie qu'une
story a au moins une tâche, jamais que ses tâches couvrent ses critères : US-004 a été
déclarée terminée au regard de ses tâches et non de ses critères alors que cette porte
donnait 100/100. Limite assumée : cette étape vérifie une déclaration, pas une
implémentation — elle attrape le scénario qu'aucune tâche ne mentionne, pas la tâche qui
le mentionne sans le traiter.

## Exigences de qualité

| Sujet | Cible |
| --- | --- |
| Affichage d'un écran | Moins de 2 secondes pour 95 % des requêtes |
| Volume de référence | 50 personnes, 100 projets, 5 ans d'historique |
| Tests | Toutes les règles de calcul et tous les droits |
| Couverture de tests | 90 % des branches sur le code de calcul, 85 % des branches sur le contrôle d'accès, 90 % des lignes ailleurs |

La couverture de branches mesure si chaque comparaison a été éprouvée dans les deux
sens. C'est la seule métrique qui dit quelque chose d'utile sur des règles à seuils :
une règle à trois paliers peut afficher 100 % des lignes en n'ayant jamais franchi un
seul seuil. Elle n'est produite que par Xdebug en mode `coverage`, avec
`pathCoverage="true"` dans `phpunit.xml` ; PCOV ne mesure que les lignes et reste
bien plus rapide. D'où le partage : branches sur le code de calcul, qui est du PHP
pur et s'exécute en quelques millisecondes, lignes sur le reste. Le contrôle
d'accès, lui aussi du PHP pur, est mesuré en branches pour la même raison : une
table de droits se trompe dans un cas sur seize sans qu'une ligne manque.

Son seuil est plus bas, à 85 %, et ce n'est pas une tolérance accordée à du code
moins soigné. Xdebug compte comme branche le chemin `UnhandledMatchError` de
chaque `match`, que PHP rend inatteignable dès que le `match` couvre tous les cas
d'un enum. Une table de droits écrite ainsi — un `match` par action, un par rôle —
porte donc un plafond mécanique bien en dessous de 100 %. Mesuré sur les seules
branches atteignables, le contrôle d'accès dépasse 99 %.

Un seuil qu'on ne peut pas atteindre ne protège rien : il pousse à écrire des
tests dont le seul effet est de faire monter le compteur, par exemple en appelant
une méthode privée par réflexion. La règle 07 demande de tester le comportement,
pas l'implémentation ; le seuil est donc fixé à un niveau que le code franchit
honnêtement, et sert de cliquet contre les régressions.

Dans les deux cas, la couverture se collecte **hors de FrankenPHP**, par le SAPI
CLI. La documentation officielle de FrankenPHP range pcov parmi les extensions
non supportées, « non thread-safe, SIGSEGV en mode classique », et renvoie
explicitement à l'exécution de PHPUnit hors de FrankenPHP. Les tests des règles
de calcul ne s'en trouvent pas gênés : ils sont du PHP pur, sans serveur. Reste
à vérifier au démarrage qu'un Xdebug stable existe pour PHP 8.6 : au 8 septembre
2026, seule une préversion était publiée.

### La pyramide des tests, telle qu'elle est

**Constat acté le 28 décembre 2026.** La règle 07 vise environ 70 % de tests unitaires,
20 % d'intégration et 10 % de bout en bout. La pyramide réelle est différente :

| Niveau | Classe de base | Méthodes de test | Part | Visée par la règle 07 |
| --- | --- | --- | --- | --- |
| Unitaires | `TestCase` | 152 | 25,2 % | ~70 % |
| Intégration | `KernelTestCase`, `WebTestCase` et leurs dérivées | 400 | 66,4 % | ~20 % |
| Bout en bout | `PantherTestCase` | 50 | 8,3 % | ~10 % |

Mesure sur le commit `987bd6d`, en méthodes `public function test…` et non en exécutions
(un fournisseur de données ne compte qu'une fois). L'audit du sprint 4 donnait, avec le
même classement et avant les derniers correctifs du sprint, 26,7 / 64,6 / 8,8. La commande,
à la racine du dépôt :

```bash
docker compose exec -T app sh -s <<'EOF'
for f in $(find tests -name '*Test.php'); do
  echo "$(grep -m1 -oE 'extends [A-Za-z]+' "$f" | cut -d' ' -f2) $(grep -cE 'public function test' "$f")"
done | awk '{ k = $1 == "TestCase" ? "unitaires" : ($1 == "PantherTestCase" ? "bout-en-bout" : "integration"); n[k] += $2; t += $2 }
  END { for (k in n) printf "%s %d %.1f %%\n", k, n[k], 100 * n[k] / t; print "total", t }'
EOF
```

**La raison de l'écart.** Les droits se prouvent à la frontière HTTP. Un test unitaire de
*voter* ou de table de droits prouve qu'une règle répond juste ; il ne prouve pas qu'une
route, un écran ou une opération d'API l'appelle. La règle 5 du projet exige des droits
identiques sur tous les canaux, et cela ne se vérifie qu'en les traversant : ces preuves
sont des tests d'intégration, et leur nombre croît avec les routes et les profils. Les
calculs restent, eux, éprouvés en unitaire.

**Seuil de non-régression : la part des tests unitaires ne descend pas sous 25 %.** Ce
n'est pas une nouvelle cible qui vaudrait la règle 07, seulement un plancher : il interdit
de s'éloigner davantage de l'état acté. La marge est faible à dessein.

### Où la couverture est mesurée, et ce que cela expose

**Décision du Product Owner du 27 décembre 2026.** La couverture n'est plus mesurée
sur une *pull request*. Elle l'est sur `main` après fusion, et une fois par jour.

Ce que cela corrige est mesuré : l'étape de tests et couverture portait **98 % du
temps de l'intégration continue**, 4 736 secondes sur 4 837. Un seul test en portait
la moitié — `StatusAccessTest::…DirectorSeesTheStatusOfEveryProjectOnBothChannels`,
**2 175 secondes** sous la couverture de chemins, contre **0,5 seconde** sans
couverture et **7,2 secondes** avec la seule couverture de lignes. Les soixante tests
de navigateur, souvent soupçonnés, ne pèsent que 3,4 %. La cause est la couverture de
chemins elle-même : `pathCoverage="true"` n'est lu que lorsqu'une couverture est
demandée, et le coût d'instrumentation croît avec le nombre de chemins exécutés, non
avec le nombre de tests.

D'où le partage :

| Déclencheur | Ce qui s'exécute |
| --- | --- |
| *Pull request*, exécution manuelle | Style, PHPStan, Deptrac, la suite **nue**, le contrat OpenAPI, les deux contrôles de couverture documentaire, l'image de production |
| `push` sur `main`, et une fois par jour | La même suite **avec** Xdebug et `pathCoverage`, puis les trois seuils |

Les seuils eux-mêmes ne bougent pas : 90 % des lignes, 90 % des branches sur
`src/Pilotage`, 85 % sur `src/Acces`.

**Ce que la décision expose, sans détour.** Les trois seuils cessent d'être une porte
de fusion ; ils deviennent un constat *a posteriori*. Une *pull request* qui fait
tomber la couverture de branches sous son seuil est donc fusionnable, et la chute se
découvre sur `main` — au plus tard le lendemain, par l'exécution quotidienne. La
règle 07 continue d'exiger 80 % : elle est désormais vérifiée après coup et non
avant. Le cliquet contre les régressions reste, mais il se déclenche une fois la
régression entrée.

Une mesure quotidienne sur chaque *pull request* ouverte n'est pas exprimable : un
`schedule:` GitHub s'exécute sur la branche par défaut. Il faudrait construire une
matrice depuis `gh pr list`, ce que le prototype ne fait pas.

Suite prévue : `US-038`, qui doit rendre l'intégration continue proportionnée au
changement — une modification purement documentaire n'a pas à payer la suite entière.

## Sécurité

- Mots de passe hachés par le composant Security de Symfony, limitation des tentatives de connexion.
- Protection CSRF, politique de sécurité du contenu, cookies sécurisés.
- Secrets hors du dépôt, analyse des dépendances à chaque livraison.
- Journal des connexions, des exports et des changements de droits.
- Coûts par profil absents des journaux et des messages d'erreur.

## Décisions à rédiger avant de coder

| ADR | Question | Position de départ |
| --- | --- | --- |
| ADR-01 | Application unique ou plusieurs services ? | Application unique en modules |
| ADR-02 | Twig ou client JavaScript séparé ? | Twig, Stimulus et Live Components |
| ADR-03 | Calculer à la lecture ou stocker les résultats ? | Calcul à la lecture ; seuls les statuts sont historisés |
| ADR-04 | Format commun des connecteurs ? | Le format CSV de `docs/03-donnees.md` |
| ADR-05 | Où déployer la démonstration ? | Railway |
| ADR-10 | Comment les assets arrivent-ils au navigateur ? | AssetMapper sans Node, Stimulus, UX Icons (Lucide) |
| ADR-06 | Comment dessiner les graphiques ? | SVG écrit par le serveur, sans bibliothèque (arbitrage du 27/12/2026, qui remplace la position de départ) |
| ADR-07 | Quel fournisseur d'IA ? | Un seul au départ, derrière une interface |
| ADR-09 | Framework CSS ou CSS natif ? | CSS natif et `design/theme.css`, comme les maquettes ; les bibliothèques CSS restent à comparer pour la v0 |

## Maintenance des versions

Les versions de la pile sont datées : elles vieillissent, et les vérifier à la
main ne tient pas dans la durée.

Un contrôle automatisé passe à intervalle régulier sur les versions des outils
et des dépendances, et **regroupe ses constats dans une seule issue ou une seule
pull request**, jamais une par dépendance. Il couvre les dépendances Composer,
l'image de base, les actions d'intégration continue, et signale les avis de
sécurité.

Ce contrôle complète l'analyse des dépendances à chaque livraison : celle-ci
bloque une livraison vulnérable, celui-là entretient la pile sans attendre
qu'une livraison la révèle.

Pour le prototype, ce contrôle n'ajoute aucun outil : il s'appuie sur
`composer audit`, `composer outdated`, `npm audit` si une dépendance front existe,
et la comparaison de l'étiquette de l'image Docker. Il y ajoute une analyse de
compatibilité et de criticité, pour que la mise à jour puisse être lancée dans la
foulée. Voir ADR-08.

## Environnements

- Local : Docker Compose, une commande pour démarrer et charger le jeu fictif.
- Démonstration : même image, données fictives, accès protégé par mot de passe.
- Date de référence réglable, pour rejouer le jeu fictif au 18 janvier 2027.

### L'image de production se suffit à elle-même

AssetMapper n'a pas d'étape de construction **Node**, mais il en a une : les assets
des bibliothèques sont téléchargés par `importmap:install` et le manifeste est écrit
par `asset-map:compile`. L'image de production exécute les deux, puisque
`composer install --no-scripts` ne les déclenche pas. Sans eux l'application démarre
et répond sur `/sante`, mais toute page qui charge Stimulus répond 500.

`public/assets/` et `assets/vendor/` sont produits, jamais versionnés, et le
`.dockerignore` les exclut : sans cette exclusion, `COPY . /app` embarque les artefacts du
poste et l'image passe les essais pour une mauvaise raison.

### `.dockerignore` en liste blanche

**Décision du 27 décembre 2026.** `.dockerignore` exclut tout, puis réintroduit les seuls
chemins dont l'image de production a besoin. Une liste noire laisse entrer tout fichier
nouveau, sauf si quelqu'un pense à l'exclure ; la liste blanche inverse la charge de la
preuve. Les artefacts produits (`public/assets/`, `assets/vendor/`) restent exclus, même
quand leur répertoire parent est réintroduit. Ce qui manque à la liste doit faire échouer
l'emploi ci-dessous, pas la démonstration.

L'étage de développement ne copie pas le code : il est monté en volume, en local comme en
intégration continue. La liste blanche n'a donc pas à réintroduire pour lui `tests/` ni
`scripts/`.

### Ce que l'emploi « image de production » construit et vérifie

L'emploi `production-image` construit l'étage `prod` du `Dockerfile` **depuis un export
`git archive` du commit vérifié**, démarre l'image sans aucun volume, en `APP_ENV=prod`,
devant un PostgreSQL jetable, et joue les migrations. Il exige une réponse 200 sur :

| Chemin | Ce que cela prouve |
| --- | --- |
| `/sante` | L'application démarre |
| `/connexion` | Une page qui charge gabarits et assets se rend |
| Un fichier servi depuis `public/assets` | Les assets compilés sont dans l'image et le serveur les sert |

`/sante` seul ne suffit pas : le 27 décembre 2026, l'image répondait 200 sur `/sante` et
500 sur `/connexion`.

**Pourquoi `git archive` et non le répertoire de travail.** L'export ne contient que ce qui
est versionné. Un poste de développement porte des fichiers produits (`public/assets`,
`assets/vendor`) qui ont masqué ce défaut : la construction locale héritait des assets du
développeur et réussissait. Construire depuis l'export est la forme qui l'a reproduit, et
elle donne le même résultat sur un poste et sur la machine d'intégration.
