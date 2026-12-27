# Audit technique et sécurité — sprint 4

Étape 5 de l'ordre de travail d'un écran (`docs/04-design-system.md`). Audit du 27/12/2026, après les
trois audits UX, UI et accessibilité de l'étape 4 (`audit-ux.md`, `audit-ui.md`, `audit-a11y.md`).

| | |
| --- | --- |
| Pile détectée | Symfony seule, un seul `composer.json`, aucun `package.json` |
| Mode | **Séquentiel**, un seul agent, une seule mesure PHPUnit à la fois |
| Commit | `0fb2d1d` (branche du sprint 4) **plus 5 fichiers modifiés non commités** : `.bmad/sprint-status.yaml`, `assets/styles/app.css`, `docs/04-design-system.md`, `templates/components/ProjectSheetLive.html.twig`, `tests/Panther/LayoutCompositionTest.php` |
| Volume | `src/` 244 fichiers, 11 247 lignes (sprint 3 : 222 / 9 757) · `tests/` 105 fichiers, 14 714 lignes (89 / 12 144) |
| Toutes les commandes | `docker compose exec -T app …` |

## Score global : 86/100 (sprint 3 : 92)

| Axe | Score | Sprint 3 | |
| --- | --- | --- | --- |
| Architecture | **22/25** | 25 | Deux règles de calcul écrites hors de `src/Pilotage` ; ADR-06 contredit le code |
| Qualité du code | **21/25** | 22 | Six méthodes de plus de 30 lignes (une nouvelle, avec de la logique) ; `CHANGELOG.md` toujours absent |
| Tests | **19/25** | 20 | Pyramide inchangée, deux tests non exécutés, un test qui coûte 54 % de la couverture |
| Sécurité | **24/25** | 25 | Aucune faille de droits ; deux raccourcis déclarés contre la règle 11, et une lecture qui écrit |

**Constats bloquants : 2** (B1 et B2 ci-dessous). Aucun ne touche aux droits : la parité écran / API tient.
Un bloquant est un constat qui enfreint un invariant écrit dans `CLAUDE.md` ou dans la spécification, et que
le sprint ne devrait pas fermer sans traiter.

## Mesures de départ, vérifiées et non crues

| Contrôle | Commande | Résultat |
| --- | --- | --- |
| Suite complète sans couverture | `php -d memory_limit=2G bin/phpunit` | **1107 tests, 8962 assertions, 1 ignoré, 1 incomplet**, 2 min 06 s |
| Style PER-CS 3.0 | `vendor/bin/php-cs-fixer fix --dry-run` | **0 fichier sur 357** à corriger |
| PHPStan niveau maximal | `vendor/bin/phpstan analyse --no-progress` | **Aucune erreur** ; `phpstan.neon` sans baseline ni `ignoreErrors` |
| Dépendances entre modules | `vendor/bin/deptrac analyse --no-progress` | **0 violation, 0 ignorée, 0 non couverte**, 847 autorisées (736 au sprint 3) |
| Conteneur | `bin/console lint:container` | Aucune erreur |
| Gabarits du projet | `bin/console lint:twig templates` | 22 fichiers valides (19 au sprint 3) |
| YAML | `bin/console lint:yaml config` | 20 fichiers valides |
| Dépendances | `composer audit` | **Aucune vulnérabilité** |
| Versions | `composer outdated --direct` | Seule `phpunit/phpunit` 13.5.5 → 13.5.6 (correctif) |
| Garde-fous de CI | `scripts/ci/no-tolerated-errors.sh`, `check-task-coverage.php`, `check-mockup-coverage.php`, `check-openapi-contract.sh` | Les quatre sortent à 0 (20 scénarios couverts, 13 stories avec maquette, contrat OpenAPI identique) |

Deux sorties sont à lire avec précaution :
- `bin/console lint:twig` sans argument signale 12 fichiers en erreur : ce sont les gabarits du profileur dans
  `vendor/` (`profiler_dump`, `file_link`, `abbr_class` inconnus hors du bundle de débogage). Aucun fichier du projet.
- `bin/console doctrine:schema:validate` : le mappage est correct, **la base n'est pas synchronisée** avec lui. Quinze
  tables (`projets`, `temps`, `echeances`…) sont créées par migration et n'ont pas d'entité ; trois index
  (`imports_type_idx`, `import_findings_import_idx`, `idx_journal_acces_survenu_le`) existent en base et pas dans
  le mappage. Ce n'est pas une anomalie de production (le schéma est piloté par migrations, `doctrine:migrations:status` :
  7 exécutées, 0 en attente), mais la commande ne peut pas servir de garde-fou tant que cet écart n'est pas écrit.

## 1. Architecture — 22/25

| Contrôle | Résultat |
| --- | --- |
| Sens des dépendances | Deptrac : 0 violation. `Pilotage` ne dépend que de `Shared` |
| Calcul sans framework | `grep -rln "^use \(Symfony\|Doctrine\|ApiPlatform\)" src/Pilotage` : **0 fichier** |
| Écritures entre modules | `INSERT`/`UPDATE` : uniquement dans `Projet`, `Suivi`, `Integration`, `Acces`, chacun sur ses tables |
| Poids de la couche Web | `src/Web` : 5 503 lignes sur 11 247 (**49 %**), 108 fichiers |

**−2 points : la règle de calcul à un seul endroit n'est pas tenue sur deux chiffres neufs (B1).**

- **Écart de marge** : `Pilotage\Criterion\MarginGapCriterion` calcule « marge vendue moins marge à terminaison, en points »
  (`docs/02`, ligne 89). `src/Web/Portfolio/HomeFiguresService.php:60` refait la soustraction
  (`$sold->sub($completion)`) pour écrire « écart de X points » sous l'indicateur de marge de l'accueil.
- **Part facturée du contrat** : `Pilotage\PortfolioFigures::$invoicedShare` la calcule pour l'accueil ;
  `src/Web/Portfolio/ProjectSheetBuilder.php:64` la recalcule (`$invoiced->div(...)`) pour la fiche, à partir de
  `(int) round($project->montantContrat * 100)` : un flottant converti en centimes, là où le reste du projet manipule des `Ratio`.
  Cette part n'est définie nulle part dans `docs/02`.
- Les sommes par profil et par semaine de `StaffingViewBuilder` (7 additions de `Ratio`) restent dans `Web` : de l'agrégation
  et non une règle, mais c'est le même réflexe, et `docs/02` ne les couvre pas non plus.

**−1 point : la décision d'architecture n'est pas à jour (B2).** `docs/adr/ADR-06-bibliotheque-de-graphiques.md` décide
**Symfony UX Chart.js** et écarte en toutes lettres « graphiques rendus côté serveur en SVG » (« pas d'infobulle au survol
sans JavaScript »). `docs/05-architecture.md:155` répète Chart.js. US-036 a livré exactement l'option écartée, sans ADR qui la remplace.
La règle 3 de `CLAUDE.md` (spécification d'abord, puis code) n'est pas tenue, et la contradiction n'a pas été signalée.

**Non retiré, mais à connaître :**
- **Cinq dépôts SQL vivent dans `src/Web/Portfolio/`** (`ProjectFactsRepository`, `ConsumptionSeriesRepository`,
  `BillingScheduleRepository`, `RemainingWorkRepository`, `WeeklyTimeRepository`) et lisent les tables de `Projet`, `Temps`, `Suivi`
  et `Finance`. Trois portent un commentaire `shortcut:` qui le dit. Deptrac lit les classes, pas le SQL (il l'écrit lui-même
  dans `deptrac.yaml`) : la frontière « un module n'écrit jamais dans les tables d'un autre » n'est vérifiée que par la lecture. Aucune écriture hors module trouvée.
- **Une lecture écrit.** `ProjectStatusService::forProject` exécute un `INSERT … SELECT` d'historique à chaque lecture de statut
  (TASK-045, conditionné au changement de statut, atomique). Une page d'accueil en fait donc 36 pour 12 projets. C'est documenté
  dans la classe, mais un `GET` n'est plus sûr au sens HTTP, et `ACC-10` demande un recalcul « à chaque import ou saisie ».
- **Cinq répertoires vides** dans `src/` (`ApiResource`, `Controller`, `Entity`, `Repository`, `Assistance`), plus `Suivi/Entity` et `Temps/Entity` : de l'échafaudage resté.

## 2. Qualité du code — 21/25

| Contrôle | Résultat |
| --- | --- |
| PHPStan max, sans liste tolérée | Aucune erreur sur `src/` et `tests/` |
| PER-CS 3.0 | 0 / 357 |
| Complexité | Pas de mesure outillée ; les dix plus longues méthodes ont été relues |

**Longueur des méthodes.** Mesurée par un script jetable (jetons PHP, de `function` à l'accolade fermante), **appliqué aux deux
commits** pour que la comparaison soit honnête (`php /tmp/m.php`, `src/` à `0fb2d1d` ; `git archive af31593` pour le sprint 3) :

| Seuil | Sprint 3 (`af31593`) | Sprint 4 | Écart |
| --- | --- | --- | --- |
| Méthodes | 616 | 707 | +91 |
| > 10 lignes (cible) | 120 | 144 | +24 |
| > 20 lignes (limite) | 16 | 21 | **+5** |
| > 30 lignes | 5 | **6** | **+1** |

Les six : `OperationCatalog::all` (100, était 91), `SchemaCatalog::components` (51), `Version20261224010001::up` (44),
**`ConsumptionChartBuilder::chart` (40, neuve)**, `SchemaCatalog::properties` (34), `ImportResource::__construct` (34).
Les catalogues et la migration sont des déclarations littérales de complexité 1. **`ConsumptionChartBuilder::chart` ne l'est pas** :
elle assemble près de 20 arguments, appelle 6 aides et porte la géométrie. `StaffingChartBuilder::forProject` (29),
`HomeAlertsService::alertOf` (25) et `HomeAlertWording::finding` (25) sont les autres méthodes neuves au-dessus de 20.
(Le sprint 3 comptait 29 méthodes > 20 avec un autre outil ; le même script que ci-dessus en trouve 16 sur ce commit.
Seule la comparaison à outil constant est valable.)

**−3 points** : six méthodes > 30 lignes dont une avec de la logique (−2, barème du sprint 3 plafonné, aggravé d'un point
pour la méthode neuve) ; `CHANGELOG.md` toujours absent (−1, règle 10).

**Ce qui a bien tenu** : `Pilotage` reste en PHP pur, la couverture de ses branches monte (96,87 %), et le sprint a ajouté 91 méthodes
sans qu'aucune erreur PHPStan ni écart de style n'apparaisse.

## 3. Tests — 19/25

```
Suite sans couverture : Tests: 1107, Assertions: 8962, Skipped: 1, Incomplete: 1   (2 min 06 s)
Suite avec couverture de branches (Xdebug, pathCoverage), même configuration que la CI :
Lignes                   : 98,33 %  (2592/2636, seuil 90 %)      scripts/ci/check-line-coverage.php
Branches src/Pilotage    : 96,87 %  (371/383,  seuil 90 %)      scripts/ci/check-branch-coverage.php
Branches src/Acces       : 90,12 %  (228/253,  seuil 85 %)      scripts/ci/check-branch-coverage.php
Branches, tout src/      : 87,97 %  (2086/2371) — information, aucun seuil
```

Les trois seuils sont tenus ; `Pilotage` gagne 0,33 point, `Acces` est inchangé. (Le seul échec observé pendant la mesure de
couverture est un `[critical] Uncaught PHP Exception … secret internals` écrit dans la sortie : c'est le journal d'un test
(`ProblemDetailsTest`, ligne 101) qui vérifie justement qu'un secret n'est pas exposé ; il n'est pas un échec.)

**La pyramide** (règle 07 : ~70 / ~20 / ~10) est mesurée en **méthodes de test**, classées par classe de base
(`TestCase` → unitaire, `KernelTestCase`/`WebTestCase` → intégration, `PantherTestCase` → bout en bout), avec **le même script
sur les deux commits** (`php /tmp/p.php`) :

| Niveau | Sprint 3 | Sprint 4 | Part au sprint 4 | Cible |
| --- | --- | --- | --- | --- |
| Unitaires | 121 | 149 | **26,7 %** | ~70 % |
| Intégration | 327 | 361 | 64,6 % | ~20 % |
| Bout en bout | 39 | 49 | 8,8 % | ~10 % |

(L'audit du sprint 3 donnait 89 / 347 / 39, soit 18,7 % : un autre classement des classes. À outil constant, la part des unitaires est
passée de 24,8 % à 26,7 % : **à peine mieux, et loin de la cible**. Ce n'est pas un écart comblé.) Par exécutions et non par méthodes :
264 des 1107 tests joués sont dans `Pilotage`, `Unit` et `Veille`.

**−6 points (−5 au sprint 3) :**

1. **Pyramide inversée, toujours sans exception écrite** (−2). `grep -n -i pyramide docs/05-architecture.md CLAUDE.md` ne trouve rien :
   la règle 07 est enfreinte sprint après sprint sans qu'aucun document le dise. C'est la quatrième mention.
2. **Deux tests ne s'exécutent pas** (−2), inchangés : `ChannelParityTest` (ignoré : `/api/projets/{id}/calculs/{indicateur}`
   n'existe pas) et `ProjectListScreenTest` (incomplet : « Atterrissage » écrit `— j` au lieu de « non calculable »).
   Le troisième, `ReadTimeMeasurementTest`, est volontairement hors suite.
3. **Un trou de droits sur les graphiques** (−1). Le graphique de staffing a son test (`testAnotherManagersProjectShowsNoChartAndNotItsFigures`,
   `testNoAbsenceAppearsOnTheChart`). **Le graphique de consommation n'a ni test de droits ni assertion qu'aucun coût n'apparaît dans son SVG.**
   Il n'en fuit pas par construction (il ne lit que `temps.jours` et `reste_a_faire.jours`), mais rien ne le fixerait si quelqu'un y ajoutait un coût.

**Ce qui est bien :** deux doublures de test seulement dans tout `tests/` (`grep -rn "createMock\|getMockBuilder\|->expects("`), le temps est
injecté (`MockClock`, aucun `sleep` réel), aucun test sans assertion repéré, et la parité écran / API de l'accueil a ses huit tests
(`HomeScopeTest` : alertes, actions, chiffres, temps saisi, directeur, anonyme sur les deux canaux).

4. **Un seul test consomme 54 % de la mesure de couverture** (−1) : 24 requêtes cumulées dans un même processus, voir la section 6. Ce n'est pas un défaut de
   comportement, c'est un défaut de forme qui rend la boucle de vérification inutilisable.

## 4. Sécurité — 24/25

OWASP Top 10:2025, vérifié sur la pile qui tourne (`APP_ENV=dev`, voir section 8).

| # | Menace | Constat |
| --- | --- | --- |
| A01 | Contrôle d'accès | Anonyme → **401 `application/problem+json`** sur `/api/accueil/chef-de-projet`, `/api/projets`, `/api/projets/P001/staffing`, `/api/couts-profils` ; 302 sur `/accueil` (`curl` dans le conteneur) |
| A02 | Mauvaise configuration | **Neuf en-têtes présents** sur `/connexion` : CSP (nonce par requête, `default-src 'none'`), nosniff, X-Frame-Options DENY, HSTS 63 072 000 s, Referrer-Policy no-referrer, COOP, COEP, CORP, Permissions-Policy. Cookie de session `HttpOnly`, `SameSite=Lax`, `Secure` automatique |
| A03 | Chaîne d'approvisionnement | `composer audit` : aucune vulnérabilité ; aucune nouvelle dépendance au sprint 4 |
| A04 | Cryptographie | Argon2id, 128 MiB, t=3 (`config/packages/security.yaml`) ; aucun secret littéral dans `src/`, `config/`, `compose.yaml`, `Dockerfile`, `.github/` (recherche par motif) |
| A05 | Injection | Requêtes paramétrées partout où `Connection` est utilisé ; **aucun `\|raw`** dans `templates/` ni `src/`, donc tout le SVG des graphiques est échappé par Twig |
| A06 | Conception | `login_throttling` : 5 tentatives / 15 min |
| A07 | Authentification | Session invalidée à la déconnexion ; inactivité gérée par `IdleSessionListener` |
| A08 | Intégrité | CI verte requise ; actions GitHub épinglées par empreinte |
| A09 | Journalisation | `AccessJournal` : refus enregistrés avec identifiant haché (`SecurityAuditSubscriberTest`), détail tronqué à 200 caractères |
| A10 | Conditions exceptionnelles | Erreurs en `application/problem+json` sans trace |

### Ce que le sprint 4 demandait d'éprouver

**La parité écran / API / export de l'accueil.** Tenue pour les droits : les trois services (`HomeAlertsService`, `HomeFiguresService`,
`WeeklyTodoService`) lisent la même `ProjectListRepository`, qui passe par `PortfolioService::visibleProjects()` et donc par `AccessGate` ;
`HomeController` et `HomeProvider` appellent les mêmes trois services. `HomeScopeTest` le prouve sur C01, C02 et le directeur.
**Deux réserves :**
- **Le directeur n'a pas la même chose sur les deux canaux.** Son écran (`acces/accueil_directeur.html.twig`) ne montre ni alertes ni actions de la
  semaine ; `GET /api/accueil/chef-de-projet` lui répond 200 avec les alertes des 12 projets (`testTheDirectorSeesEveryProjectThroughTheSamePolicy`
  l'assert). Pas de fuite (le directeur voit tout), mais l'API sert plus que l'écran, sous un nom de chef de projet.
- **Aucun export n'existe** : `ExportAccessTest` l'écrit lui-même. La parité « export » n'est donc pas vérifiable, seulement préparée.

**Les graphiques.** SVG écrit par le serveur, sans script. `ConsumptionSeriesRepository` ne lit que des **jours** (`SUM(jours)` sur `temps` et
`reste_a_faire`) ; `StaffingChartBuilder` n'en lit que des jours fermes, provisoires et de besoin, et ne dessine aucune absence. **Aucun coût journalier
ni aucun montant ne passe par ces deux constructeurs** : vérifié par lecture, non par test (voir Tests, point 3). Le titre et le résumé lisible par lecteur d'écran
sont construits à partir des mêmes nombres.

**La défense en profondeur du graphique de staffing : réelle, mais l'énoncé du sprint la décrit de travers.** Le graphique ne porte **aucune porte à lui**.
Il délègue à `StaffingSeries` → `StaffingService::project()`, qui a la sienne (`Action::StaffingView` sur le propriétaire du projet, 404 identique pour un projet
inexistant et pour celui d'un autre). Avant lui, `ProjectSheetLive::load()` appelle `ProjectSheetService::forProject()`, qui passe par
`PortfolioService::project()` (`Action::ProjectView`) puis `ProjectStatusService` → `ProjectIndicatorsService` (`Action::ProjectMarginView`). Retirer une porte
ne casse donc rien parce qu'il en reste **deux autres sur le chemin**, pas une seule, et la plus proche du graphique est celle de `StaffingService`, non celle de
`ProjectIndicatorsService`. Réserves : (1) dans `AccessPolicy`, `ProjectView` et `StaffingView` valent aujourd'hui la même chose (`Own` / `All`), la redondance
est donc une même table lue sous deux clés ; (2) **je n'ai pas rejoué la mutation** (elle exige de modifier `src/`, interdit ici) : c'est une lecture, pas une preuve.

**−1 point** pour trois points déclarés ou constatés qui s'écartent de la règle 11 sans la tenir :
- `PasswordPolicy` : pas de refus des mots de passe courants ou compromis (règle 11 : « bloquer »). Raccourci déclaré, « avant que des comptes réels existent ».
- `ImportAccessListener` : contrôle d'origine à la place d'un jeton par formulaire (raccourci déclaré). Un client d'API sans `Origin` ni `Referer` passe.
- Une lecture qui écrit (section 1) : un `GET` déclenché depuis un autre site (balise image) pourrait inscrire un changement de statut dans l'historique. L'impact est
  faible (c'est un état dérivé, déjà vrai) ; la mention est nécessaire parce que `SameSite=Lax` laisse passer les navigations `GET` de premier niveau.

### Le coût de l'accueil : trois services, trois lectures de la liste complète

Le commentaire `shortcut:` des trois services dit « acceptable à 12 projets ». Mesure : sonde jetable dans `tests/` (supprimée), client Symfony sans couverture,
5 appels consécutifs sur pile chaude, environnement `dev`.

| Appel | Projets | Temps par appel |
| --- | --- | --- |
| `GET /accueil` (C01) | 4 | 58, 29, 25, 26, 25 ms |
| `GET /api/accueil/chef-de-projet` (directeur) | 12 | 65, 60, 60, 61, 62 ms |

Une page calcule 3 × 12 = 36 statuts, soit environ **1,7 ms par statut**, et chacun écrit une instruction d'historique (section 1). **À 12 projets, c'est acceptable** : 60 ms
contre 2 000 ms de cible (NFR-001, 2 s pour 95 % des requêtes). Extrapolation linéaire, **non mesurée** au-delà de 12 :

| Hypothèse de coût par projet | Accueil à 100 projets (volume de NFR-002) | Plafond de 2 s atteint vers |
| --- | --- | --- |
| 5 ms (mesure ci-dessus) | ≈ 0,5 s | ≈ 400 projets |
| 8,4 ms (2,8 ms de l'ADR-03 × 3 lectures) | ≈ 0,84 s | ≈ 240 projets |

**Le raccourci tient jusqu'au volume de référence de 100 projets et cesse de tenir entre 240 et 400 projets**, ou plus tôt si l'accueil gagne une
quatrième région (le commentaire le dit déjà). Deux autres coûts à ne pas oublier : chaque alerte « échéance non facturée » ajoute une requête
(`HomeAlertsService::lateInstalment`), et les 36 écritures d'historique par page deviennent 300 à 100 projets. Partager une seule lecture entre les trois
services divise le coût par trois et coûte une demi-journée ; ce n'est pas urgent, mais c'est moins cher à faire avant le quatrième service que après.

## 5. Les six points laissés ouverts par l'audit du sprint 3

| # | Point | État | Mesure |
| --- | --- | --- | --- |
| 1 | `CHANGELOG.md` absent | **Inchangé** (troisième sprint) | `ls CHANGELOG.md` : absent |
| 2 | Pyramide des tests | **Inchangé** : écart non comblé, toujours non consigné | Unitaires 24,8 % → 26,7 % à outil constant, cible ~70 % ; `grep -n -i pyramide docs/05-architecture.md CLAUDE.md` : aucun résultat |
| 3 | Méthodes > 30 lignes | **Aggravé** | 5 → 6 (`ConsumptionChartBuilder::chart`, 40 lignes, neuve) ; > 20 lignes : 16 → 21 ; aucune exception écrite pour les catalogues |
| 4 | `/api/projets/{id}/calculs/{indicateur}` | **Inchangé** | `bin/console debug:router` : route absente ; `ChannelParityTest` toujours ignoré (`markTestSkipped` ligne 127) ; la définition de terminé d'`US-006` reste non satisfaite |
| 5 | Index `(projet_id, date_prevue)` d'`US-012` | **Inchangé** | `psql … \d echeances` : seul `echeances_pkey (projet_id, libelle, date_prevue)` ; aucun `CREATE INDEX` sur `echeances` dans `src/Migrations`. La clé primaire sert la sélection par projet mais pas le tri par date |
| 6 | `docs/architecture/api.md` : 28 routes citées pour 26 | **Sans objet, mais le défaut a changé de forme** | Le fichier est maintenant `project-management/architecture/api.md`, ne cite plus de total, **n'a pas été modifié depuis le 24/12** et liste 27 lignes ; **14 opérations existent** (`docs/openapi.yaml`). Il documente `/api/accueil` alors que la route livrée est `/api/accueil/chef-de-projet`, et `GET /api/projets/{id}/lots` n'existe pas. Rien ne distingue le livré du prévu |

Sur 6 points : **0 réglé, 4 inchangés, 1 aggravé, 1 déplacé**. Les points 2 et 3 ont toujours la même forme : soit le code change, soit
la règle le dit. Cela fait désormais deux audits que la règle n'est ni tenue ni amendée.

## 6. Le coût de la CI

### Ce que la CI a mesuré

Source : `gh api repos/{owner}/{repo}/actions/runs/<id>/jobs`, durée de chaque étape (fin moins début). Un seul emploi, entièrement séquentiel.

| Étape | `648dbfb` (21 min) | `0fb2d1d`, tête du sprint 4 (80 min 38 s) | Part |
| --- | --- | --- | --- |
| **Tests et couverture (Xdebug, pathCoverage)** | **1 302 s** | **4 736 s (78 min 56 s)** | **98 %** |
| Construction de l'image | 26 s | 31 s | 0,6 % |
| PostgreSQL jetable | 13 s | 26 s | 0,5 % |
| Installation des dépendances | 10 s | 11 s | 0,2 % |
| Configuration de `buildx` | 10 s | 12 s | 0,2 % |
| PHPStan | 7 s | 7 s | 0,1 % |
| PHP-CS-Fixer | 2 s | 3 s | 0,1 % |
| Tout le reste (Deptrac, audit, schéma, 6 contrôles de seuils et de contrat, Panther disponible) | ≈ 6 s | ≈ 8 s | 0,2 % |
| **Total de l'emploi** | **1 383 s** | **4 838 s** | |

**La question n'est donc pas « combien d'emplois en parallèle » : 98 % du temps est dans une seule commande.** Paralléliser le style, PHPStan et Deptrac
fait gagner moins de 15 secondes sur 4 838.

### Où va le temps dans cette commande (reproduit en local)

Même suite, même image, même base, une mesure à la fois, `--log-junit` pour la durée de chaque test :

| Configuration | Durée | Rapport au sans-couverture |
| --- | --- | --- |
| Sans couverture | **126 s** | 1× |
| Couverture de **lignes** seule (Xdebug `coverage`, `pathCoverage="false"`) | **227 s** (3 min 47 s) | 1,8× |
| Couverture de **branches et chemins** (configuration de la CI) | **3 865 s** (64 min) de tests, 4 042 s au total avec une sonde de 160 s retirée | **31×** |

La machine locale fait 82 % du temps de la CI (3 865 s contre 4 736 s) : les ordres de grandeur se transposent, pas les secondes exactes.

**Une classe de tests fait 54 % de la mesure** : `StatusAccessTest::testNfr004TheDirectorSeesTheStatusOfEveryProjectOnBothChannels`
(`tests/Acces/StatusAccessTest.php:85`, 12 projets × 2 canaux = 24 requêtes dans un même noyau, sans redémarrage).

| Test | Sans couverture | Avec branches et chemins | Sans les chemins (lignes) |
| --- | --- | --- | --- |
| `…TheDirectorSeesTheStatusOfEveryProjectOnBothChannels` | 0,5 s | **2 175 s (36 min 15 s)** | **7,2 s** |
| Les 16 autres tests de `StatusAccessTest` | 1,1 s | 26 s | n.m. |

Les 24 requêtes ne coûtent pas le même prix : en répétant 5 fois la même requête d'accueil sous couverture avec chemins, la sonde a mesuré 16, 22, 28, 34 puis
41 s, **+6 s à chaque requête** ; sans couverture, 60 à 65 ms constants. Le coût sous couverture croît donc avec le nombre de requêtes servies par un même
processus. **Je n'ai pas établi pourquoi** (hypothèses non éprouvées : un défaut de `Xdebug 3.6.0alpha1`, une version alpha, ou la façon dont l'analyse de
chemins accumule des données). Ce qui est établi : retirer les chemins ramène ce test de 2 175 s à 7,2 s.

| Répertoire de tests | Tests | Sans couverture | Avec branches et chemins | Facteur |
| --- | --- | --- | --- | --- |
| `Acces` | 440 | 29,0 s | 2 868 s (dont **2 175 s** pour le test ci-dessus) | 99× |
| `Functional` | 114 | 10,4 s | 284 s | 27× |
| `Pilotage` | 215 | 1,6 s | 150 s | 94× |
| **`Panther` (les 60 tests de navigateur)** | **60** | **65,9 s** | **132 s** | **2×** |
| `Consistency` | 15 | 1,5 s | 128 s | 85× |
| `Web` | 70 | 7,0 s | 113 s | 16× |
| `Integration` | 94 | 6,0 s | 102 s | 17× |
| `Api` | 36 | 3,5 s | 46 s | 13× |
| `Unit`, `Veille`, `Suivi`, `Smoke` | 63 | 0,8 s | 42 s | — |

**Les 60 tests de navigateur, que la story `US-038` soupçonne, coûtent 132 s sur 3 865 : 3,4 %.** Ils ne sont pas le problème. Le problème est que toute requête
HTTP passée par le noyau Symfony coûte de l'ordre de 100 fois plus cher sous l'analyse de chemins ; les tests qui font le plus de requêtes dans un même processus
(`StatusAccessTest`, `ChannelParityTest` 275 s, `ProjectSheetTest` de `Consistency` 128 s, `MarginDetailMaskingTest` 105 s) dominent.

### Ce que cela change pour `US-038`

| Levier | Gain estimé en CI | Preuve |
| --- | --- | --- |
| Sortir le test du directeur de la passe de branches (ou le découper en un test par projet, qui ne cumule plus les requêtes) | **−2 175 s locales, ≈ −2 660 s en CI : de 79 à ≈ 35 min** | Mesuré en local (2 175 s → 7,2 s sans chemins) ; la projection CI applique le rapport 1,225 |
| Passe de lignes sans chemins pour le seuil de 90 % (227 s) et chemins seulement là où un seuil de branches existe (`src/Pilotage`, `src/Acces`) | Non chiffré | **Éprouvé sans résultat** : restreindre `<source>` à `src/Pilotage` et `src/Acces`, avec chemins, a laissé la suite au même test pendant plus de 6 minutes ; j'ai interrompu la mesure. Le coût se trouve dans le code de ces deux modules, pas dans `Web` |
| Paralléliser les contrôles légers | < 15 s | Somme des étapes hors tests |
| Ne pas lancer les tests pour une poussée qui ne touche que `docs/`, `project-management/` ou `design/` | 100 % de l'étape sur ces poussées | Les 10 secondes restantes sont les garde-fous de documents |
| Séparer les 60 tests de navigateur | ≈ 66 s en CI, hors du chemin critique | Mesuré : 3,4 % de la couverture |

Le plafond que la story propose (20 à 30 minutes) est atteignable **sans changer d'outil de couverture et sans retirer de garantie** en traitant d'abord le premier
levier. Il ne l'est pas avec les seuls emplois parallèles.

## 7. Plan d'action priorisé

| # | Action | Impact | Effort |
| --- | --- | --- | --- |
| 1 | **`US-038`, premier levier** : sortir `testNfr004TheDirectorSeesTheStatusOfEveryProjectOnBothChannels` de la passe de branches, ou le découper par projet | CI −44 % (≈ −44 min) ; Tests +1 | Faible |
| 2 | **B1** : retirer de `Web` l'écart de marge (`HomeFiguresService:60`) et la part facturée (`ProjectSheetBuilder:64`) pour les appeler dans `Pilotage`, avec leurs tests d'abord et leur formule dans `docs/02` | Architecture +2 | Faible |
| 3 | **B2** : amender `ADR-06` (statut « remplacé par … ») et `docs/05:155` : SVG serveur, infobulle par `<title>` et rangées de survol | Architecture +1 | Faible |
| 4 | Créer `CHANGELOG.md` (Keep a Changelog) — troisième sprint de retard | Qualité +1 | Faible |
| 5 | Écrire dans `docs/05` la pyramide telle qu'elle est et la raison (droits prouvés à la frontière HTTP), **ou** engager un plan chiffré ; idem pour les catalogues de contrat | Tests +2, Qualité +1 | Faible |
| 6 | Découper `ConsumptionChartBuilder::chart` (40 lignes, près de 20 arguments) | Qualité +1 | Faible |
| 7 | Exposer `/api/projets/{id}/calculs/{indicateur}` ou amender `US-006`, puis fermer le test ignoré ; clore le test incomplet « non calculable » | Tests +2 | Moyen |
| 8 | Ajouter l'index `(projet_id, date_prevue)` sur `echeances` (migration + test de plan) | `US-012` conforme | Faible |
| 9 | Test de droits et d'absence de coût sur le graphique de consommation | Tests +1 | Faible |
| 10 | Liste de mots de passe courants ; jeton CSRF sur le formulaire d'import | Sécurité +1 | Moyen |
| 11 | Partager une seule lecture entre les trois services de l'accueil, avant d'en ajouter un quatrième | Marge de volume ×3 | Moyen |
| 12 | Marquer dans `project-management/architecture/api.md` ce qui est livré ; décider si le directeur a son propre accueil d'API | Cohérence | Faible |
| 13 | Rendre `doctrine:schema:validate` utilisable : filtrer les tables sans entité, déclarer les trois index | Garde-fou | Faible |

Gain visé : 86 → 99 au mieux (actions 1 à 10, toutes tenues).

## 8. Ce que cet audit n'a pas vérifié

- **Aucun essai en production.** La pile tourne en `APP_ENV=dev` ; les pages d'erreur et les en-têtes de production n'ont pas été éprouvés tels qu'ils seront servis. Le `Dockerfile` et `compose.yaml` relèvent de l'audit Docker suivant, et je ne les ai pas jugés.
- **Aucune charge.** L'accueil a été mesuré à 4 et 12 projets, sur 5 appels. Les tableaux de volume (100, 240, 400 projets) sont des **extrapolations linéaires** ; `ReadTimeMeasurementTest` (ADR-03) n'a pas été rejoué sur le code du sprint 4, car il vide les tables.
- **La défense en profondeur du staffing n'a pas été rejouée par mutation** : je ne pouvais pas modifier `src/`. La conclusion repose sur la lecture du chemin d'appel et sur le test existant.
- **Les fuites de coût dans les graphiques sont établies par lecture du code**, pas par un test qui lirait le SVG d'un chef de projet.
- **La cause de la lenteur de la couverture n'est pas établie.** J'ai montré qu'elle disparaît sans l'analyse de chemins et qu'elle croît avec le nombre de requêtes par processus ; je n'ai pas isolé la version d'Xdebug (3.6.0 alpha 1) ni mesuré une autre version. Mon essai « couverture de chemins seulement sur `Pilotage` et `Acces` » a été **interrompu** avant résultat.
- **Je n'ai pas mesuré la couverture sans le test du directeur** : le gain de 44 % est une soustraction de durées, pas une nouvelle exécution complète.
- **Les durées de la CI sont des durées d'étapes** lues par `gh api`, pas un profil ; le rapport 1,225 entre CI et local vient d'une seule paire de mesures.
- **La complexité cyclomatique n'a pas été mesurée par un outil** (aucun n'est installé) ; seules les longueurs l'ont été.
- **Aucun test d'intrusion**, aucune attaque sur les actions de Live Components, aucun essai de contournement du contrôle d'origine de l'import.
- **La pyramide dépend de mon classement** par classe de base : une classe qui étend `TestCase` mais touche la base serait comptée unitaire. Le nombre est reproductible, il n'est pas la vérité.
- **`composer audit` ne voit que les avis publiés.** Les licences des dépendances n'ont pas été revérifiées (aucune dépendance nouvelle au sprint 4).
- **Hors de ma portée, sans cause identifiée :** le serveur MCP GitHub n'a pas pu se connecter (erreur d'en-tête d'autorisation) ; j'ai utilisé la commande `gh`.

### Incidents de la mesure

- J'ai lancé **par erreur deux mesures PHPUnit en même temps pendant une vingtaine de secondes** : la première avait été lancée en tâche de fond, son enveloppe a été
  déclarée terminée alors que le processus vivait encore. J'ai arrêté les deux (les miens, par leur numéro) et refait **une seule** mesure propre ; aucun chiffre de ce
  rapport ne vient de la mesure interrompue. Les sondes ultérieures ont été lancées une à une.
- Le mode automatique a **refusé** une commande contenant `rm -rf /tmp/cov` dans le conteneur (règle `Bash(rm -rf:*)`). Je ne l'ai pas contournée : le répertoire était
  inutile à supprimer, j'ai continué sans. Aucune conséquence sur les résultats.
- La mesure de couverture de référence contient **1 108 tests** et non 1 107 : une sonde jetable (`tests/Acces/ZzProbeHomeCostTest.php`) y figurait. Elle a été
  retirée, ainsi qu'un fichier de configuration de sonde (`tests/zz-probe-phpunit.xml`). Les 160 s de la sonde sont déduites des totaux ci-dessus. La base de test
  garde l'état laissé par la dernière sonde interrompue ; la prochaine suite la recharge.
- État final de l'arbre : les cinq fichiers modifiés du départ, plus ce rapport ; aucun fichier de `src/`, `templates/`, `assets/`, `docs/` ou `.github/` touché
  par moi, rien commité, aucune branche créée. `var/comptes-demo.txt` n'a pas été lu.
