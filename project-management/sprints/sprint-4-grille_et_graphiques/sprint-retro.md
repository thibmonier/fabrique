# Rétrospective du sprint 4 — la grille, les graphiques et l'accueil

Format Starfish, comme aux sprints 1 à 3. Rétrospective du 27/12/2026, après les cinq audits
(`audit-ux.md`, `audit-ui.md`, `audit-a11y.md`, `audit.md`, `audit-docker.md`) et avant le sprint 5.

Provenance des chiffres : `git log` (commits `0fb2d1d`, `878a40f`, `2a7b3d8`), `.bmad/sprint-status.yaml`,
les cinq rapports d'audit du dossier, `docs/04-design-system.md`, `docs/05-architecture.md`, la
rétrospective du sprint 3. Rien n'a été remesuré pour cette rétrospective : ce qui est cité vient
d'un de ces documents, et la source est nommée. Ce qui vient du brief de la rétrospective et que je
n'ai pas pu revérifier est marqué comme tel.

## Le sprint en chiffres

- **24 points sur 24 engagés ; 26 tâches sur 26** d'après le brief. Écart à noter :
  `.bmad/sprint-status.yaml` compte **27 tâches** au tableau (`board.md`) et porte `TASK-129`
  (« Contrôle de composition en intégration continue ») **`to-do`**, ainsi que `US-023`, `US-035` et
  `US-036` en `review` et non `done`. Le « 26 sur 26 » exclut donc `TASK-129`, c'est-à-dire **la
  tâche que le sprint avait inscrite pour empêcher la composition de redériver** (voir plus bas).
- **1 107 tests, 8 962 assertions** (`audit.md`), PHPStan niveau maximal sans baseline, Deptrac à
  0 violation, `composer audit` sans vulnérabilité, couverture : 98,33 % lignes, 96,87 % branches
  sur `Pilotage`, 90,12 % sur `Acces`. **Tout est vert, et pourtant cinq bloquants.**
- **Score des audits** : technique 86/100 (92 au sprint 3), UX 60/100 (58), UI 45/100 (62, mais
  rubrique différente : **61/100 rejoué avec la rubrique du sprint 3**), accessibilité AA 84/100
  (77 au sprint 3), Docker 60/100 (premier audit Docker).

## La question posée d'avance : « maquette avant code » a-t-elle tenu ?

**Réponse : elle a tenu comme procédure, pas comme résultat. Le sprint a obéi à la règle ; l'application
ne ressemble toujours pas à ses maquettes.**

Ce qui a tenu, preuves à l'appui :

- Les quatre stories du sprint nommaient leur maquette et passaient la porte
  `check-mockup-coverage.php` (13 stories avec maquette, sortie 0 en `audit.md`). Aucune écriture
  d'écran sans référence, ce qui est précisément ce que le Product Owner avait vu casser au sprint 3.
- La règle n'a pas rejoint les actions non faites : elle est inscrite dans `docs/04`, tenue par un
  script en CI, et n'a pas été contournée.

Ce qui n'a pas tenu : **l'objectif du sprint, « l'application ressemble à ses maquettes ».**
`audit-ui.md` répond à cette question en une ligne mesurée : « les couleurs, oui ; la composition,
à moitié ; les maquettes, peu ». Faits :

- **UI-B1** : sur la fiche projet, **0 px d'espace vertical entre les sections**, là où la maquette
  en met 18. La grille posée par `US-035` ne s'applique pas aux composants Live (racine `<div>`
  enfant de `main`, le `gap` ne l'atteint pas). C'est la première story du sprint, celle qui devait
  empêcher exactement cela.
- **UI-M1** : sur l'accueil du chef, deux cartes de **309 px contre 120 px** là où la maquette les
  étire à 452 px, et quatre indicateurs de **139, 120, 120, 157 px** là où la maquette en fait 139
  chacun. Ce sont les relevés du Product Owner, confirmés par mesure.
- Le sprint 3 avait prédit la faille dans cette même rétrospective : « la porte vérifie qu'un
  fichier existe ». `docs/04` (étape 2) dit toujours la même chose : fichier nommé, version sombre,
  maquettes sur le disque. **Aucune comparaison du code à la maquette.** L'action 6 de la
  rétrospective du sprint 3 (« la porte compare le code à la maquette ») n'a pas été faite : voir
  le décompte.

**Lecture franche.** La règle a déplacé l'erreur, elle ne l'a pas supprimée. Avant : écrans sans
référence. Maintenant : écrans avec référence, vérifiés contre elle par personne avant l'audit. Le
Panther `LayoutCompositionTest` existe, mais il a laissé passer UI-B1 et n'a été étendu qu'après
l'audit (`878a40f`, +52 lignes dans ce fichier).
La règle tiendra au sprint 5 **à une condition** : que « comparer à la maquette » devienne une
mesure en CI (hauteurs, espacements, ordre) et non un jugement a posteriori. Sinon elle rejoindra
les actions non faites sous une autre forme : respectée à la lettre, vide de sens.

**Nuance honnête sur les scores.** L'UI passe de 62 à 45 parce que la rubrique a changé (elle
mesure désormais composition et fidélité, que le sprint 3 ne jugeait pas, depuis un seul rôle) ; à
rubrique constante, 61 contre 62 : **le sprint n'a ni amélioré ni dégradé le système visuel, il a
ajouté de la composition et du graphique sans toucher aux jetons** (mêmes 9 tailles, mêmes 18
espacements, mêmes états absents). L'audit UX le dit de la même façon : +2 n'est « pas une
progression démontrée ».

### La question pour le sprint 5

> **Combien des cinq bloquants du sprint 4 la CI aurait-elle vus ?** Aujourd'hui : **0 sur 5.**
> Au sprint 5, la réponse doit être **au moins 3 sur 5**, vérifiée en réintroduisant chaque défaut
> (voir les actions 3, 4 et 5). La règle « maquette avant code » aura alors tenu ; sinon, elle ne
> sera qu'une règle de plus que les audits, et non la CI, font respecter.

## Les cinq bloquants : aucun trouvé par la CI

| # | Bloquant | Rapport | Trouvé par | La CI l'aurait-elle vu ? | État |
| --- | --- | --- | --- | --- | --- |
| 1 | L'image `prod` ne démarre pas depuis un dépôt propre (`/connexion` → 500) | `audit-docker.md` B1 | Audit Docker | Non : la CI ne construisait jamais l'étage `prod` | **Corrigé** (`2a7b3d8`, rouge puis vert, `docs/05` d'abord) |
| 2 | Fiche projet : 0 px entre les sections | `audit-ui.md` UI-B1 | Audit UI (mesure) | Non | **Corrigé** (`878a40f`, test Panther étendu) |
| 3 | Deux règles de calcul écrites hors de `src/Pilotage` (écart de marge, part facturée) | `audit.md` B1 | Audit technique (lecture) | Non | **Ouvert** |
| 4 | `US-036` livre le SVG que `ADR-06` écarte en toutes lettres | `audit.md` B2 | Audit technique (lecture) | Non | **Ouvert** |
| 5 | Lot de saisie en texte libre : « Recete » accepté, dérive +12,3 % → +15,5 % | `audit-ux.md` U-01 | Audit UX (rejoué à l'écran) | Non | **Ouvert, persiste depuis le sprint 3** ; écart déjà enregistré dans `docs/04` |

Le bloquant 5 est **compté pour son effet** par l'audit, pas découvert ; je le garde parce qu'il
illustre le point suivant : un écart consigné dans `docs/04` n'est pas un écart traité.

L'audit d'accessibilité, lui, ne trouve **aucun bloquant** et 4 majeurs, dont M1 (focus à 2,16:1 sur
les graphiques) né dans ce sprint, et M2 à M4 qui **persistent depuis le sprint 3**.

**Autre fait, et il compte pour la question centrale : les audits ont tourné sur `0fb2d1d`, le commit
déjà fusionné en PR #8.** L'ordre « audits avant revue » que le Product Owner vient d'inscrire a
fonctionné, mais il place les audits **après** la fusion : les deux bloquants corrigés l'ont été
sur `main`, et les trois autres y sont toujours.

## Continuer

- **Des audits indépendants, avec leur preuve de rôle.** Les trois audits UX/UI/accessibilité ont
  ouvert les deux rôles (chef de projet et directeur) et le disent par des preuves de page
  (`h1`, 403 sur `/imports` pour le chef, nombre de projets visibles). Ce que le sprint 3 n'avait pas
  pu faire est fait. Ils ont trouvé ce que **1 107 tests verts n'ont pas trouvé**.
- **L'ordre « audits avant revue ».** Première application, premier résultat : la revue part d'un état
  audité, les bloquants sont connus avant la démonstration et non découverts devant le Product Owner.
- **La porte « maquette avant code ».** Elle a empêché de recoder des écrans sans référence
  (stories sans maquette recensées à la fin du sprint 3 : `US-021`, `US-024`, `US-026`, `US-027`,
  `US-031` ; leur état actuel n'a pas été revérifié). Elle reste utile ; elle est insuffisante (voir « Commencer »).
- **Corriger en rouge puis vert, avec la mesure.** `2a7b3d8` reproduit d'abord le défaut à la main
  (`/sante` 200, `/connexion` 500, le message exact de Symfony), puis le ferme et remesure sur la
  même archive propre (`git archive HEAD`). `878a40f` étend le test de composition avant
  de toucher à la CSS. C'est la règle 07 appliquée à un correctif, comme demandé.
- **Mesurer la CI au lieu de l'accuser.** L'hypothèse « Docker ralentit la CI » est réfutée par les
  journaux : 69 s sur 4 837 s, soit **1,4 %** ; l'essentiel (4 736 s) est dans l'étape de tests, dont
  un seul test consomme 54 % de la mesure de couverture (`audit.md` § 6).

## Faire plus

- **Mesurer à la source, dans le navigateur, sur une copie propre.** Les constats qui ont tenu cette fois
  (0 px, 309 contre 120 px, `/connexion` en 500, 1,4 % de part Docker) ont tous été obtenus en
  exécutant la chose elle-même : `getComputedStyle`, `git archive` puis `docker build`, `gh run view`.
  C'est la seule méthode qui n'ait produit aucune rétractation.
- **Écrire ce qui n'a pas été vérifié, avant les scores.** Les cinq rapports le font (section
  « Non vérifié » ou « Ce que cet audit n'a pas vérifié »). C'est ce qui permet de lire le
  « 2 min 14 s à froid » comme une mesure de CI et le « 9 s par emploi » comme une estimation.
- **Documenter le refus du mode automatique au lieu de le contourner.** Deux commandes refusées (la
  suppression de la sonde `A11yProbeTest.php`, la lecture des variables de `.env`) sont signalées
  dans les rapports, pas détournées.

## Faire moins

- **Se fier à un test vert pour dire qu'un écran est conforme.** Le sprint avait pour DoD « chaque écran
  touché est comparé à sa maquette par une capture, pas par lecture de code ». La capture a été
  faite (`TASK-108`), et UI-B1 est passé quand même : la comparaison était visuelle, non mesurée.
- **Annoncer un chiffre de volume sans en vérifier l'unité.** Voir le fait 4 plus bas ; deux
  communications au Product Owner ont dû être corrigées.
- **Lancer une story sur le titre de sa maquette ou de sa feuille de route sans relire les
  décisions.** Voir le fait 3.

## Arrêter

- **Reporter une action de rétrospective.** Voir le décompte : **0 action sur 6 faite** au sprint 4,
  après 2 sur 6 au sprint 2. Aucune n'a même été inscrite comme tâche : `board.md` du sprint 4 liste 27 tâches,
  dont 26 issues des stories et une transverse (`TASK-129`). **Pas une pour `CHANGELOG.md`, pas une pour
  l'index, pas une pour `api.md`.** Une action qui n'est pas une tâche n'est pas dans le sprint ;
  elle est dans un souhait. C'est la cause racine, et elle est mécanique, pas morale.
- **Consigner un écart dans `docs/04` et le croire traité.** U-01 (lot libre) y est depuis le
  sprint 3 : il est devenu bloquant pour son effet sur un chiffre. Les écarts enregistrés ont une
  date ; ils n'ont ni échéance ni responsable.
- **Écrire « inchangé » sans dire ce qui le coûterait.** L'audit technique du sprint 4 le formule
  mieux que nous : sur les points 2 et 3, « soit le code change, soit la règle le dit. Cela fait
  deux audits que la règle n'est ni tenue ni amendée ».

## Commencer

- **Une porte qui compare, pas qui constate l'existence** (action 5). Les valeurs à extraire sont
  connues et mesurées par l'audit UI sur la maquette rendue : hauteurs de cartes, 18 px d'espace,
  rangées de quatre indicateurs égales. Un test d'écran qui échoue si elles s'écartent de la maquette.
- **Un étage `prod` testé en CI** (action 3) : le projet promettait « Démonstration : même image »
  (`docs/05-architecture.md:183`) sans jamais exécuter cette image. Un emploi de CI sans image
  `prod` n'est pas une CI de la production.
- **Une section « Décisions applicables » dans chaque brief et chaque story** (action 4), avec les
  ADR et lignes de `docs/05` citées, pas résumées. Voir le fait 3.
- **Mesurer une grandeur et son unité avant de la communiquer** (action 9).

## Les faits à regarder en face

### 1. Les actions non faites s'accumulent : 0 sur 6, et la cause est dans la forme

Décompte de ce qui avait été décidé (sources : rétrospectives des sprints 2 et 3, audit technique du
sprint 4 § 5 vérifié par commande dans le rapport) :

| Sprint | Actions posées | Faites | Non faites |
| --- | --- | --- | --- |
| 2 → bilan en rétro 3 | 6 | **2** | 4 |
| 3 → bilan ici | 6 | **0** | **6** |

Détail des six actions du sprint 3, état mesuré au 27/12/2026 :

| # | Action | Depuis | État | Preuve |
| --- | --- | --- | --- | --- |
| 1 | `CHANGELOG.md`, première tâche du sprint 4 | **sprint 2** (3 sprints) | **Non faite**, et non planifiée | `ls CHANGELOG.md` : absent (`audit.md` § 5) ; aucune tâche au `board.md` |
| 2 | Trancher la pyramide : rééquilibrer ou amender `docs/05` | **sprint 2** | **Non faite** | Unitaires 26,7 % pour ~70 % ; `grep pyramide docs/05-architecture.md CLAUDE.md` : rien |
| 3 | Détail de calcul par l'API ; test ignoré supprimé | **sprint 2** (`US-006`) | **Non faite** | Route absente de `debug:router`, `markTestSkipped` toujours ligne 127 de `ChannelParityTest` |
| 4 | Index `(projet_id, date_prevue)` (`US-012`) | sprint 3 | **Non faite** | Seule `echeances_pkey` existe ; aucune migration |
| 5 | `api.md` à jour ou supprimé | **sprint 2** | **Non faite, défaut changé de forme** | Fichier non modifié depuis le 24/12, 27 lignes pour 14 opérations réelles, cite `/api/accueil` alors que la route est `/api/accueil/chef-de-projet` |
| 6 | La porte compare le code à la maquette | sprint 3 | **Non faite** | `docs/04` n'a pas changé de ce côté ; `TASK-129` toujours `to-do` ; UI-B1 et UI-M1 |

Autres mesures de l'audit technique, qui ne sont pas des actions de rétrospective mais qui
s'accumulent de la même façon : méthodes de plus de 30 lignes **5 → 6** (aggravé), de plus de 20
lignes **16 → 21** ; deux tests qui ne s'exécutent pas ; `ADR-06` contredit par le code.
Le seul point sur les six de l'audit du sprint 3 qui change est le 6 : « sans objet » (le fichier a
déménagé), pas réglé.

**Pourquoi.** Le sprint 3 a écrit « si elles le sont encore au sprint 5, la question portera sur la
valeur de cette rétrospective ». Nous sommes au sprint 4 et la réponse est déjà là : les six actions
ont été **écrites dans un document de rétrospective et nulle part ailleurs**. Un sprint planifie des
user stories ; il n'a pas planifié des actions. Les audits du sprint ont en revanche fait ce
qu'aucune rétrospective ne fait : ils ont mesuré chaque point par commande. Le problème n'est pas
l'oubli, c'est le circuit.

**Proposition, ferme.** Une action qui traîne depuis trois sprints est soit **faite**, soit
**supprimée avec une raison écrite**, soit **transformée** en quelque chose de plus petit qu'on
tiendra. Pas de quatrième report. Voir « Les actions » : chacune des six reçoit un de ces trois sorts.

### 2. Cinq bloquants trouvés par des audits, aucun par la CI

Voir le tableau plus haut. Le plus parlant est le bloquant 1 : **l'image de production ne démarrait
pas depuis un dépôt propre, et quatre sprints de CI verte ne l'ont pas vu.** Les causes, vérifiées
dans le message de `2a7b3d8` et `audit-docker.md` :

1. `.dockerignore` n'excluait ni `public/assets` ni `assets/vendor` ; `COPY . /app` embarquait donc
   les assets compilés du poste de développement. L'image locale `fabrique-prod` fonctionnait
   **pour une mauvaise raison**.
2. Le `Dockerfile` installait avec `--no-scripts` et ne lançait jamais `importmap:install`,
   `asset-map:compile` ni `cache:warmup`.
3. La CI construisait l'image de développement et **jamais l'étage `prod`**.

Le point commun avec les quatre autres bloquants : **un contrôle existait, il portait sur autre chose
que ce qui comptait.** La porte de maquette vérifie un fichier, pas l'écran. Deptrac vérifie les
classes, pas où vit la formule. La CI construit une image, pas celle qu'on déploie. Les tests passent
sur l'environnement de test, pas sur `APP_ENV=prod`. Chaque garde-fou est vrai ; aucun ne regarde le
bon objet. Les audits ont, eux, regardé l'objet.

Et le défaut inverse, car il faut le dire aussi : cinq audits en parallèle sur une CI qui dure
**1 h 19 minutes** (4 736 s de tests sur 4 837 s, `audit-docker.md`) ne se transforment pas en
porte de PR. Tant que `US-038` n'est pas faite, « audit avant fusion » reste un vœu.

### 3. Deux erreurs de brief de l'assistant : ce qu'elles ont en commun

- **Sprint 3** : `symfony/ux-live-component` ajouté contre la règle 24, sur un brief qui
  l'annonçait « déjà installé » (`sprint-review.md` du sprint 3, § 8).
- **Sprint 4** : `US-036` livre du SVG rendu côté serveur ; `ADR-06` décide Symfony UX Chart.js et
  écarte ce SVG « en toutes lettres ». La contradiction n'a pas été signalée, contre la règle 3 de
  `CLAUDE.md`. Le titre même de la story (« en SVG servi par le serveur ») et le texte du
  `sprint-goal.md` (« reproductibles en Twig, sans Node ni bibliothèque ») portent l'erreur avant
  la première ligne de code. Je ne peux pas établir, depuis les documents, si le Product Owner a vu
  cette contradiction à l'approbation ; je ne l'affirme pas.

**Ce qu'elles ont en commun.** Dans les deux cas, **le brief a été écrit à partir d'un état
supposé du monde, pas de la source qui fait autorité.** Au sprint 3 : un état de dépendances
supposé (« installé »). Au sprint 4 : une faisabilité établie sur les maquettes (13, 23 et 47 `<svg>`,
zéro `<canvas>`, ce qui est un fait vrai) au lieu d'une lecture de la décision. La question
posée était « est-ce faisable ? », la question qu'il fallait poser était « est-ce décidé, et comment ? ».
Ni la règle 24 (« dépendance déjà installée ? ») ni la règle 3 de `CLAUDE.md` n'ont de contrôle : elles
sont lues quand on s'en souvient. **Les deux erreurs sont aussi les seules du sprint qui sont des
écarts à un document écrit** ; celles d'exécution ont été trouvées et corrigées.

**Ce qui l'empêcherait.** Trois choses, par ordre de force :

1. **Un contrôle mécanique, en CI** : tout paquet ajouté à `composer.json` doit être nommé dans
   `docs/05-architecture.md` ou un ADR, et un ADR « remplacé » doit pointer vers le remplaçant.
   Le cas du sprint 3 aurait été rouge.
2. **Un champ obligatoire du brief et de la story** : « Décisions applicables », ADR cités avec la
   ligne, pas résumés. Le cas du sprint 4 aurait été vu par celui qui l'écrit.
3. **L'amendement avant le code** : si le SVG est le bon choix, `ADR-06` change d'abord (c'est
   l'action 3 du plan de l'audit technique, effort faible). Le Product Owner tranche ; le code ne
   précède pas la décision.

### 4. Des mesures fausses communiquées au Product Owner : ce qui distingue celles qui ont tenu

Les deux affirmations fausses (`audit-docker.md`, tableau « Ce que j'ai vérifié sur les mesures de la
demande ») :

- **Des tailles d'images additionnées** : « 27 Go annoncés, 0 octet libéré ». `docker images` compte les
  couches partagées dans chaque ligne ; `docker system df -v` donne `fabrique-prod` = 989 Mo dont
  913,5 Mo partagés avec la base et **75 Mo propres**.
- **Une purge de cache proposée** : **~1,5 Go seulement des 26,72 Go** concernent Fabrique, le reste
  vient d'autres projets de l'hôte. Une purge globale aurait coûté 2 à 3 minutes de cache chaud, pas
  de l'espace libéré.

Et ce qui a **tenu** : le tag épinglé de FrankenPHP, la cause des 2 Go (Chromium : 736 Mo, couche
de 775 Mo), le fait que Docker n'explique pas la CI (1,4 %), le volume vivant `fabrique_database`.

**Ce qui distingue.** Les affirmations qui se sont révélées fausses étaient **une valeur lue dans une
colonne d'un listing**, sans qu'on ait établi ce que la colonne mesure (partagé ou propre) ni à qui
appartient la ligne (Fabrique ou l'hôte). Celles qui ont tenu étaient **des mesures prises sur la
chose, avec leur unité et leur périmètre** : `docker history` couche par couche, `docker system df -v`
avec « propre » et « partagé », `gh run view` avec les secondes. Même l'hypothèse la plus plausible
(« c'est Docker qui ralentit la CI ») est tombée à la mesure. La règle, valable pour les
chiffres du brief comme pour ceux d'un rapport : **une grandeur sans unité de compte et sans
propriétaire est une impression.** Elle se dit par une phrase de méthode, et c'est ce que
l'action 9 institue.

Le sprint 3 disait déjà « mesurer avant de conclure » (8 scénarios annoncés pour 5, 33 tâches pour
34). Ce n'est pas l'ignorance qui a recommencé, c'est qu'aucun contrôle ne la rattrape.

### 5. Trois tests de `US-023` écrits après le code

D'après le brief de cette rétrospective : trois tests de `US-023` ont été écrits après le code, contre
l'ordre imposé par le sprint (règle 07). **Je ne peux pas le vérifier dans `git log`** : la PR #8
a été fusionnée en un commit, `0fb2d1d`. À prendre comme un aveu de l'assistant, non comme une
mesure du dépôt.

Ce que la règle 07 en dit : un correctif commence par un test qui échoue. La valeur d'un test écrit
après le code se mesure **aux mutations qu'il détecte**, pas à une phase rouge qu'il n'a pas eue :
`TASK-123` l'exige (« la preuve est une mutation : retirer la porte doit faire échouer le test »), et
l'audit technique relève que `HomeScopeTest` a ses huit tests de parité écran / API. Position :
tolérable pour trois tests dont la mutation est rapportée, **pas tolérable comme habitude**. Le
résidu est un trou réel, déjà relevé : le graphique de consommation n'a ni test de droits ni assertion
d'absence de coût (`audit.md` § 3, −1 point).

### 6. Ce qui a bien marché, sans faux modeste

- **La porte « maquette avant code » a bloqué cinq stories du backlog faute de maquette** (`US-021`,
  `US-024`, `US-026`, `US-027`, `US-031`). Elle fait ce qu'on lui demande ; on lui demandait trop peu.
- **Les audits ont trouvé ce que 1 107 tests verts n'ont pas trouvé** : 0 px d'espace, 309 contre
  120 px, `/connexion` en 500, un lot fantôme qui fausse la dérive. Les tests étaient justes ; ils
  testaient autre chose.
- **Les deux bloquants corrigés l'ont été en rouge puis vert, mesure à l'appui** (`2a7b3d8` : `/sante`
  200 et `/connexion` 500 avant, 200 et 200 après, même archive propre ; `878a40f` : test de
  composition étendu d'abord).
- **L'ordre « audits avant revue » a fonctionné dès sa première application.** La revue part des
  constats, pas de la surprise.
- **Aucune faille de droits** (`audit.md` : parité écran / API tenue, 0 violation Deptrac, 0 secret
  détecté par Trivy sur les deux images).

## Les actions

Rappel de la règle de cette rétrospective : **chaque action devient une tâche du sprint 5 avec un
identifiant `TASK-xxx` dans `.bmad/sprint-status.yaml` avant le premier jour, ou elle n'existe pas.**
« Processus » = je peux la faire seul ; « Décision du Product Owner » = elle dépend d'un arbitrage.

### A. Les six actions du sprint 3 : leur sort

| # | Action | Sort | Pourquoi |
| --- | --- | --- | --- |
| 1 | `CHANGELOG.md` | **Faire, en premier** (action 1 ci-dessous) | 30 minutes, trois sprints de retard : le report n'a aucun argument |
| 2 | Pyramide des tests | **Transformer** : décision du Product Owner (action 7) | Trois sprints sans trancher ; le choix n'est pas technique |
| 3 | Détail de calcul par l'API | **Transformer** : décision du Product Owner (action 8) | `US-006` est comptée livrée sans l'être ; soit on la livre, soit on l'amende |
| 4 | Index `(projet_id, date_prevue)` | **Faire** (action 2) | Une migration, un test de plan |
| 5 | `api.md` à jour ou supprimé | **Supprimer** le fichier (action 6) | 27 lignes pour 14 opérations, non modifié depuis le 24/12 : une doc fausse est pire qu'une absente (sprint 3) |
| 6 | La porte compare à la maquette | **Transformer** en mesure (action 5) | « Compare » n'était pas mesurable ; les valeurs le sont |

### B. Les actions du sprint 5, ordonnées

L'ordre est : ce qui coûte moins d'une heure d'abord, puis ce qui ferme un bloquant, puis les décisions.

| # | Action | Nature | Responsable | Mesurable par | Échéance |
| --- | --- | --- | --- | --- | --- |
| 1 | **Créer `CHANGELOG.md`** (format Keep a Changelog), à partir de `git log`, avec les sprints 1 à 4 | Processus | Assistant | Le fichier existe ; une entrée par sprint ; une vérification en CI échoue s'il manque une section « Unreleased » | Jour 1 du sprint 5 |
| 2 | **Index `(projet_id, date_prevue)`** sur `echeances` : migration et test | Processus | Assistant | `\d echeances` montre l'index ; test de plan de requête | Jour 2 |
| 3 | **Emploi de CI « image `prod` »** : construit l'étage `prod` depuis `git archive`, joue les migrations sur un PostgreSQL jetable, vérifie `/sante`, `/connexion` et un actif ; `.dockerignore` en liste blanche | Processus | Assistant | Réintroduire `.dockerignore` d'avant `2a7b3d8` rend l'emploi rouge ; `docs/05` d'abord (règle 3) | Fin de semaine 1 |
| 4 | **Contrôle de cohérence décision / code** : tout nouveau paquet `composer.json` nommé dans `docs/05` ou un ADR ; champ « Décisions applicables » exigé dans chaque story (ADR cités par ligne) | Processus | Assistant | Ajouter un paquet non déclaré rend le contrôle rouge ; `check-task-coverage.php` ou un frère l'applique aux stories | Fin de semaine 1 |
| 5 | **La porte compare à la maquette** : `TASK-129` terminée, et un test Panther qui extrait de la maquette rendue les hauteurs et espacements (18 px, 139 px, 452 px) et les compare à l'écran | Processus | Assistant | Réintroduire UI-B1 (retirer le correctif de `878a40f`) rend le test rouge ; idem pour UI-M1 | Fin de semaine 2 |
| 6 | **Supprimer `project-management/architecture/api.md`**, ou le remplacer par un renvoi à `docs/openapi.yaml` (déjà contrôlé en CI par `check-openapi-contract.sh`) | Décision du Product Owner (d'accord ou non) | Product Owner | Le fichier n'existe plus, ou n'a plus de liste de routes | Jour 3 |
| 7 | **Pyramide des tests** : amender `docs/05` en écrivant la répartition réelle (26,7 / 64,6 / 8,8) et la raison (droits prouvés à la frontière HTTP), **ou** engager un plan chiffré. Recommandation : amender, et ajouter un seuil de non-régression | **Décision du Product Owner** | Product Owner | Le texte est daté dans `docs/05` ; `grep pyramide docs/05-architecture.md` répond | Fin de semaine 1 |
| 8 | **`US-006` et le détail de calcul par l'API** : livrer la route et supprimer `markTestSkipped`, **ou** amender `US-006` et supprimer le test ignoré. Recommandation : amender si le Product Owner n'en veut pas ; sinon la story prend ses points | **Décision du Product Owner** | Product Owner | `ChannelParityTest` sans `markTestSkipped`, et `US-006` en accord avec `debug:router` | Planification du sprint 5 |
| 9 | **Une phrase de méthode pour tout chiffre communiqué** : valeur, unité de compte (propre ou partagé), périmètre (Fabrique ou hôte), commande ou fichier. Inscrite dans `CLAUDE.md` | Processus + **Décision du Product Owner** (l'inscrire ou non) | Assistant | Aucune correction après coup d'une mesure au sprint 5 : zéro rétractation dans `daily-notes` et dans la revue | Jour 1 |
| 10 | **`ADR-06` ou le code** : le Product Owner tranche (amender `ADR-06` vers le SVG serveur, comme le propose l'audit, ou revenir à Chart.js) ; puis `docs/05:155` et, si le SVG reste, le test de droits et d'absence de coût du graphique de consommation | **Décision du Product Owner** | Product Owner | `ADR-06` porte un statut « remplacé par … » ou le code change ; le test existe | Avant tout nouveau travail sur les graphiques |

**Le plafond.** Dix actions sont trop pour un sprint qui a 24 points de capacité. Les actions 1, 2, 9
et la partie « test » de 10 tiennent ensemble en moins d'une journée. Les actions 3, 4 et 5 sont les
trois qui répondent à la question du sprint 5 (≥ 3 bloquants sur 5 vus par la CI) ; **elles passent
avant toute nouvelle story**, y compris `US-009`. Si le Product Owner n'en veut pas, il le dit
et elles sont supprimées, pas reportées.

### C. Ce qui relève du processus, et ce qui relève du Product Owner

- **Processus (je tiens l'engagement)** : 1, 2, 3, 4, 5, et la rédaction de 9.
- **Décision du Product Owner** : 6 (supprimer `api.md`), 7 (pyramide), 8 (`US-006`), 9 (l'inscrire
  dans `CLAUDE.md`), 10 (ADR-06), et deux questions de bord plus bas.

### D. Ce que je propose de traiter autrement

1. **Une action n'existe que si elle a un `TASK-xxx`.** La rétrospective écrit ses actions dans
   `.bmad/sprint-status.yaml` avant la planification, pas dans son propre document.
2. **Trois sprints sans fermeture = décision obligatoire.** La rétrospective du sprint 5 doit pouvoir
   dire pour chaque action : faite, ou supprimée avec une raison. Pas « reportée ».
3. **Les écarts de `docs/04` reçoivent une échéance et un responsable.** Sinon ils servent
   d'alibi (U-01).

## Questions pour le Product Owner

1. **`ADR-06`** : amender vers le SVG serveur (l'option la moins chère, déjà livrée, mais « pas
   d'infobulle au survol sans JavaScript » reste vrai), ou revenir à Chart.js (fidèle à la décision de
   départ, coûteux) ? Cette décision précède l'action 10.
2. **Lot en texte libre (U-01)** : le tolérer et le dire, ou en faire une liste fermée au sprint 5 ?
   Il est bloquant pour son effet, sans être nouveau.
3. **Audits avant la fusion ou après ?** Les cinq audits ont jugé un commit déjà fusionné. Les placer
   avant la fusion suppose une CI qui ne dure pas 1 h 19 : `US-038` (5 points) doit-elle passer devant ?
4. **La purge du cache BuildKit** et les résidus locaux (`m6`) sont à vous : environ 1,5 Go
   sont à Fabrique, le reste est à d'autres projets. Une purge ciblée, jamais globale.

## Fiabilité de cette rétrospective

- **Vérifié par moi dans les documents** : les cinq rapports d'audit lus (les neuf constats cités
  viennent d'eux, sans remesure), le tableau des tâches, `docs/04`, `docs/05`, la rétrospective du
  sprint 3, `git log` et le message de `2a7b3d8` et `878a40f`.
- **Pris du brief et non revérifié** : « 26 tâches sur 26 », « 24 points sur 24 », les trois tests de
  `US-023` écrits après le code, et les montants Docker annoncés au Product Owner (27 Go, 26,72 Go).
- **Non établi** : si le Product Owner a vu la contradiction `US-036` / `ADR-06` à l'approbation ;
  si les trois tests de `US-023` figuraient ainsi dans l'historique de la branche, avant la
  fusion en un seul commit.
- **Écart de comptage signalé, pas tranché** : 27 tâches au tableau et `TASK-129` `to-do` contre
  « 26 sur 26 » au brief.
- **Ni `var/comptes-demo.txt`, ni aucun secret** n'ont été lus ; `sprint-review.md` du sprint 4,
  écrit en parallèle, n'a pas été lu.
