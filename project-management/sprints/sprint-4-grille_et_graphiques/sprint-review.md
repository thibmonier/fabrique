# Revue du sprint 4 — grille et graphiques

| | |
| --- | --- |
| Sprint | `sprint-4-grille_et_graphiques` |
| Période | 26/12/2026 → 09/01/2027 |
| Revue | 27/12/2026 |
| Branche | `feature/sprint-4-…`, fusionnée par la PR #8 (`0fb2d1d`), relue et fusionnée par le Product Owner le 27/12/2026 |
| Base | `33ce317` ; depuis, `git log 33ce317..HEAD` compte 8 commits, dont quatre après la fusion : `878a40f`, `cedfea9`, `3fa3c4c` (backlog) et `2a7b3d8` |
| Diff `33ce317..HEAD` | 133 fichiers, 7 636 insertions, 152 suppressions (`git diff --shortstat`) |

> Cette revue constate. Les décisions appartiennent au Product Owner. Les chiffres viennent
> des rapports du dossier, de `git`, de `gh` et de `.bmad/sprint-status.yaml` ; chaque mesure
> dit d'où elle vient. Ce que je n'ai pas pu vérifier est écrit comme tel.

## 1. L'objectif est-il atteint ?

> « L'application ressemble à ses maquettes. »

**Non, pas encore. Partiellement, et inégalement.** Le sprint est né du constat du Product
Owner : « les pages sont de plus en plus incompréhensibles… sans quoi il faudra repartir de
0 ». Il faut séparer trois choses que l'objectif confond.

| Volet | Verdict | Mesure, source |
| --- | --- | --- |
| La composition (grille, rangées sans trou) | **Oui sur l'accueil et les rangées d'indicateurs, non sur la fiche à la fusion** | Rangée de quatre sur une ligne à 1 440 px (`audit-ui.md`). Mais **0 px entre les sections de la fiche** à la fusion (UI-B1), corrigé depuis par `878a40f` |
| Les graphiques | **Oui, livrés** | Deux graphiques SVG sur la fiche ; séries à 3:1 minimum dans les deux thèmes (`audit-ui.md`, §3) |
| La fidélité aux maquettes | **Peu** | Jugement, non pixel : accueil du chef ~55 %, fiche ~60 %, échéancier ~40 %, staffing ~40 %, liste < 20 %, accueil du directeur < 10 % (`audit-ui.md`, §2) |
| **Avoir un système** (jetons, échelles) | **Non, et le sprint n'y a pas touché** | Score UI **45/100** ; 9 tailles de police et 18 espacements, inchangés depuis le sprint 3 |
| L'incrément tourne en production | **Non à la fusion, oui depuis `2a7b3d8`** | Voir §3 |

Score d'audit UI : **45/100**. Les rubriques du sprint 3 et du sprint 4 diffèrent (le sprint 3
n'avait ni critère de composition ni critère de fidélité). **Rejoué sur la grille du sprint 3,
le score est de 61/100 contre 62** (`audit-ui.md`). Le sprint a donc **ajouté de la
composition et des graphiques sans toucher au système**. « Ressembler aux maquettes » et
« être un système » sont deux objectifs ; le sprint a poursuivi le premier, et la revue ne doit
pas le compter pour le second.

Réponse à l'alternative du Product Owner (redresser ou repartir de zéro) : les mesures plaident
pour **redresser**. Zéro couleur en dur dans `assets/`, `src/`, `templates/`, `config/` ; aucune
couleur calculée hors des jetons ; une seule police ; aucun texte sous 4,5:1 (`audit-ui.md`,
§3). Ce qui manque est une échelle de tailles et d'espacements, pas une reprise. C'est mon
constat ; la décision est au Product Owner.

## 2. Ce qui a été livré

| US | Titre | Pts | Tâches |
| --- | --- | --- | --- |
| US-035 | Une grille unique, et la fiche qui l'habite : quatre cartes décidées | 8 | 10/10 |
| US-036 | Les deux graphiques de la fiche, en SVG servi par le serveur | 8 | 8/8 |
| US-023 | Accueil du chef de projet : alertes classées et à faire | 8 | 8/8 |

**24 points sur 24, 26 tâches sur 26.** Un écart avec `sprint-goal.md`, qui annonçait
US-035 à 5 points et US-037 (3 points) à part : `US-037` a été **absorbée par US-035**
(`TASK-125` à `TASK-128`), d'où 8 points et 10 tâches ; le total reste 24. Aucune fiche
`US-037` n'existe dans `backlog/user-stories/`. Le fichier `board.md` du dossier est **périmé**
(27 tâches à faire, 0 terminée) : il est généré et n'a pas été régénéré ; la source unique est
`.bmad/sprint-status.yaml`.

**Statut officiel : les trois stories sont `review`, pas `done`**, et le champ
`acceptance_criteria.validated` vaut `0` pour US-035 et US-036 (`sprint-status.yaml`). Aucune
n'a été acceptée par le Product Owner au sens du fichier de suivi. C'est à lui de les passer.

**Tâche transverse restée à faire : `TASK-129`**, le contrôle de composition en CI
(`to-do`). Le risque qu'elle couvrait — « la composition redérive au sprint suivant » — est
donc **ouvert**. `LayoutCompositionTest` (Panther) tient la géométrie en suite de tests, mais
pas comme garde-fou de CI dédié.

### US-035 — la grille et les cartes

Livré : une grille déclarée une seule fois dans `app.css`, appliquée aux six écrans existants ;
la fiche passe de six cartes brutes à quatre qui répondent à une question (atterrissage, marge à
terminaison, facturé, avancement) ; trois titres énoncent un constat calculé (« 3 alertes sur
vos 4 projets », « 1 échéance en retard », « Il manque 30 j de staffing sur 8 semaines ») ;
`docs/04` gagne « Composition » et « Titres : constat ou description ». Comparaison par
capture, douze captures, clair et sombre (`comparaison-captures.md`).

Non livré : la marge vendue occupe encore seule une seconde rangée (écart C-01, accepté) ; les
trois chiffres de l'échéancier sont du texte, pas des cartes bordées (C-02, à corriger en
US-012) ; **la règle de césure hebdomadaire n'est plus expliquée nulle part** depuis la
disparition de la carte « Consommé » (déclaré dans la PR).

### US-036 — les graphiques

Livré : graphique de consommation cumulée face au vendu et à l'atterrissage, graphique de
staffing, séries calculées en PHP pur, tableau de données accessible derrière chaque graphique,
test Panther dans les deux thèmes. La carte du graphique garde sa surface blanche dans les deux
thèmes (DES-03), d'où des contrastes de série identiques : consommé 4,75:1, besoin 18,91:1,
provisoire 3,38:1, vendu 6,74:1, atterrissage 3,07:1 (`audit-ui.md`, mesuré dans le navigateur).

Non livré : la courbe **s'arrête à la date de référence**, alors que la maquette prolonge le
consommé jusqu'à l'atterrissage (`docs/04`, §Graphiques) ; texte des graphiques à **5,5 px** et
texte du staffing à 8,8 px (`audit-ui.md`, responsive). **Et la décision d'architecture n'a pas
suivi** : voir B2, §4.

### US-023 — l'accueil du chef de projet

Livré : titre-constat, région Alertes classées (règle, valeur, seuil, lien), « À faire cette
semaine », quatre indicateurs, états vide et zéro écrits. L'audit UX le juge « le meilleur écran
du produit pour un gestionnaire » (`audit-ux.md`, §10).

Non livré, tous enregistrés dans `docs/04` : les **quatre indicateurs sans mini-courbe** ;
« À faire cette semaine » **vide pour C01** ; le « / 40 j » de « Temps saisis » absent. L'accueil
du directeur n'était pas dans le sprint : fidélité < 10 %.

## 3. L'incrément présenté ne démarrait pas en production

**C'est le fait que cette revue ne peut pas contourner.** L'audit Docker (`audit-docker.md`,
60/100, B1) a construit l'étage `prod` depuis `git archive HEAD`, donc depuis un dépôt propre :
`/sante` répond **200**, `/connexion` répond **500**, avec `The "@hotwired/stimulus" vendor asset
is missing`.

- **Au moment de la fusion de la PR #8 (`0fb2d1d`), l'incrément n'était pas déployable.**
- La cause : `.dockerignore` n'excluait ni `public/assets` ni `assets/vendor`, donc `COPY . /app`
  embarquait des artefacts compilés localement. L'étiquette locale `fabrique-prod` marchait pour
  la mauvaise raison, et **la CI ne construisait jamais l'étage `prod`** (`2a7b3d8`, message).
- Le sprint **ne comptait aucune story sur le déploiement** : personne n'était chargé de ce que
  cela rend visible. Quatre sprints de CI verte ne l'ont pas vu.
- **Corrigé depuis, dans `2a7b3d8`** : `docs/05` d'abord, puis étage `prod` qui compile ses
  actifs, `.dockerignore` revu, et un job de CI qui construit `prod` depuis le dépôt propre,
  joue les migrations et exige 200 sur `/sante` et `/connexion`. D'après le message du commit,
  après correction : `/sante` 200, `/connexion` 200.
- **Non vérifié, et le commit le dit lui-même** : ce job **n'a jamais tourné sur un runner**,
  et les mesures sont en arm64 quand la CI est en amd64. Je n'ai pas relancé la construction
  (consigne : ne pas toucher aux images). Tant qu'il n'a pas tourné en CI, la protection est
  une intention.
- Restent ouverts, sans bloquant : processus en **root**, aucun `php.ini` de production
  (`zend.assertions=1`, `display_errors` actif), `HEALTHCHECK` qui teste l'API d'administration
  de Caddy et non l'application (`audit-docker.md`, M3 à M5).

À propos de la durée de la CI, passée de 8 min à 1 h 19 : l'audit Docker établit que **Docker
n'y est pour rien** — 69 s sur 4 837 s (1,4 %) ; les tests sous couverture en prennent 4 736 s
(98 %). La story `US-038` (backlog, `3fa3c4c`) traite la CI proportionnée.

## 4. Les bloquants trouvés par les audits

Cinq, dont deux corrigés et trois ouverts.

| # | Bloquant | Source | État |
| --- | --- | --- | --- |
| UI-B1 | Fiche projet : 0 px entre les sections (la maquette en met 18) | `audit-ui.md` | ✅ Corrigé, `878a40f` |
| Docker B1 | L'image `prod` est inutilisable depuis un dépôt propre | `audit-docker.md` | ✅ Corrigé, `2a7b3d8` (garde-fou jamais exécuté sur un runner) |
| **B1** | **Deux règles de calcul écrites dans `src/Web`** : l'écart de marge (`HomeFiguresService.php:60`) refait la soustraction de `MarginGapCriterion` ; la part facturée (`ProjectSheetBuilder.php:64`) recalcule `PortfolioFigures::$invoicedShare` à partir d'un flottant converti en centimes. Cette part n'est définie dans aucune règle de `docs/02` | `audit.md` | ❌ Ouvert. Enfreint la règle « une règle de calcul à un seul endroit » |
| **B2** | **`ADR-06` décide Chart.js et écarte le SVG serveur ; US-036 a livré le SVG serveur.** `docs/05:155` répète Chart.js. Règle 3 (spécification d'abord) non tenue, contradiction non signalée | `audit.md` | ❌ Ouvert. Le Product Owner doit trancher : ADR remplacé, ou code remis en cause |
| **U-01** | Saisie du reste à faire : le lot est un texte libre. « Recete » à 10 j est accepté, le message de succès est le même, la dérive passe de +12,3 % à +15,5 % | `audit-ux.md` | ❌ Ouvert, persiste du sprint 3 |

Aucun bloquant d'accessibilité (`audit-a11y.md`) ; aucun ne touche aux droits : la parité écran
/ API tient (`audit.md`).

## 5. Les mesures

| Mesure | Sprint 3 | Sprint 4 | Source |
| --- | --- | --- | --- |
| Tests | 1001 | **1107** (1 ignoré, 1 incomplet) | `audit.md`, `bin/phpunit` |
| Assertions | 8 022 | **8 962** | idem |
| Couverture de lignes | 98,31 % | **98,33 %** (seuil 90 %) | `check-line-coverage.php`, `audit.md` |
| Branches `src/Pilotage` | 96,54 % | **96,87 %** (seuil 90 %) | `check-branch-coverage.php` |
| Branches `src/Acces` | 90,12 % | **90,12 %** (seuil 85 %) | idem |
| PHPStan max, style, Deptrac | — | 0 erreur, 0 fichier à corriger, 0 violation | `audit.md` |
| `composer audit` | — | aucune vulnérabilité | `audit.md` |
| Accessibilité AA | 77 | **84/100**, 0 bloquant, 4 majeurs | `audit-a11y.md` |
| UX | 58 | **60/100** | `audit-ux.md` |
| UI / design system | 62 | **45/100** (61 rejoué sur la grille du sprint 3) | `audit-ui.md` |
| Technique et sécurité | 92 | **86/100** (architecture 22, code 21, tests 19, sécurité 24) | `audit.md` |
| Docker | — | **60/100** (Dockerfile 13, Compose 17, images 15, sécurité 15) | `audit-docker.md` |

Réserves sur ces chiffres :
- **Les +7 de l'accessibilité et les +2 de l'UX ne prouvent pas une progression** : les
  audits du sprint 3 jugeaient quatre écrans depuis un seul rôle, ceux du sprint 4 neuf écrans
  avec deux rôles (`audit-a11y.md`, `audit-ux.md`). Les périmètres diffèrent.
- **Les tests et la couverture ont été mesurés sur `0fb2d1d` plus cinq fichiers modifiés non
  commités** (`audit.md`, en-tête), pas sur le `HEAD` actuel. Je n'ai relancé aucune suite.
- Accessibilité : la bordure des champs reste à **1,25:1 à 1,32:1** en clair (seuil 3:1) ;
  placeholder à 4,38:1 clair et 3,69:1 sombre ; page courante sombre à 1,29:1 ; la liste des
  projets déborde à 320 px (614 px pour 305). Anneau de focus du lien « Voir les données du
  graphique » à 2,16:1 en sombre (M1, **nouveau**, issu des graphiques de ce sprint).
- Sécurité : 24/25, deux raccourcis déclarés contre la règle 11 et une lecture qui écrit
  (`audit.md`).
- **Six méthodes de plus de 30 lignes** (une nouvelle, avec de la logique :
  `ConsumptionChartBuilder::chart`, 40 lignes) ; `CHANGELOG.md` toujours absent, quatrième
  sprint.

## 6. Ce qui est démontrable au Product Owner, et ce qui ne l'est pas

**Démontrable** (sous réserve du §3 : en développement, ou sur une image `prod` reconstruite
depuis `2a7b3d8`) :

| Écran | Ce qu'on peut montrer | Compte |
| --- | --- | --- |
| Accueil du chef | Titre « 3 alertes sur vos 4 projets », alertes avec règle, valeur, seuil et lien, quatre indicateurs, états vide et zéro | Chef de projet (`U01`, `C01`) |
| Fiche projet | Quatre cartes sur une rangée, deux graphiques, tableau de données derrière chaque graphique, espacement rétabli | Chef et directeur |
| Liste, échéancier, staffing | Titres-constats dont le chiffre est celui du tableau (staffing : 4+4+2+4+2+4+4+6 = 30) | Chef et directeur |
| Clair et sombre | Même composition dans les deux thèmes | — |

**Non démontrable, ou à ne pas présenter comme fait :**
- Une **mise en production** : le garde-fou de CI n'a jamais tourné (§3).
- La saisie du reste à faire sans lot fantôme (U-01).
- Les indicateurs avec leur mini-courbe, la courbe prolongée jusqu'à l'atterrissage.
- L'accueil du directeur, la liste à onze colonnes, l'échéancier et le staffing à la fidélité
  des maquettes.
- Une comparaison pixel à pixel : les captures sont lues par un humain, à 1 440 px, avec un
  seul compte (`comparaison-captures.md`).

## 7. Les écarts qui attendent le Product Owner

| # | Écart | Ce que dit chaque source | À trancher |
| --- | --- | --- | --- |
| 1 | **Indicateurs de l'accueil sans mini-courbe** | La maquette en dessine une par indicateur ; elle demande un historique hebdomadaire de l'atterrissage qui n'est ni dans `docs/03` ni dans `historique_statuts` | Spécifier cet historique, ou retirer la courbe de la maquette |
| 2 | **Courbe de consommation arrêtée à la date de référence** | La maquette la prolonge jusqu'à l'atterrissage, à une date de fin qu'aucune donnée ne porte | Fournir la date de fin, ou accepter l'arrêt |
| 3 | **« À faire cette semaine » vide pour C01** | La maquette liste deux points hebdomadaires ; `docs/03` en laisse trois sans point (P006, P007, P011), aucun chez C01 ; « Faire compléter les temps » et « Clore une action échue » sont déclarés illustratifs, `docs/03` interdit de les développer | Le code suit `docs/03` ; état vide écrit. Confirmer, ou autoriser les données |
| 4 | **« Facturé sur contrat » : 379 550 € / 58,7 %** | La maquette écrit **379 600 € / 59 %** ; l'oracle additionne 379 550 € et `docs/02` demande une décimale | **L'oracle tranche contre la maquette** (règle du CLAUDE.md, la spécification l'emporte) : la maquette se corrige |
| 5 | **B2 : Chart.js (ADR-06) ou SVG serveur (livré)** | ADR-06 écarte le SVG serveur ; US-036 l'a livré | Remplacer l'ADR, ou reprendre le code |
| 6 | **B1 : deux règles dans `src/Web`** | `docs/02` ne définit pas la part facturée du contrat | Définir la règle dans `docs/02` et la ramener dans `Pilotage` |
| 7 | **U-01 : le lot en texte libre** | `docs/04` l'enregistre « à coder » depuis le sprint 3 | Priorité de US-011 |
| 8 | « Marge finale » (maquette) contre « Marge à terminaison » (`docs/02`) | Contradiction signalée, **non tranchée** | Confirmer le libellé |
| 9 | Troisième alerte : « Voir le projet » (maquette) contre « Revoir le reste à faire » (code, lien par règle) | — | Confirmer le lien par règle |
| 10 | « Seuil critique : 10 % » puis « Seuil : 5 % » pour la même règle ; en-tête « semaine 3 » contre « semaine 2 » | Relevés du Product Owner, confirmés par `audit-ux.md` | Corriger ou expliquer |

## 8. Les actions de la rétrospective du sprint 3, honnêtement

Je n'ai pu vérifier que ce que les rapports du dossier écrivent.

| Constat | État |
| --- | --- |
| Chaque scénario d'acceptation est couvert par une tâche | ✅ 20 sur 20, `check-task-coverage.php` sort à 0 (`audit.md`) |
| Chaque écran touché comparé à sa maquette par capture | ✅ Douze captures pour US-035 ; pour US-036 et US-023, **je n'ai pas trouvé de rapport de capture équivalent** dans le dossier |
| `CHANGELOG.md` | ❌ Absent, quatrième sprint |
| Pyramide des tests | ❌ « Inchangée » selon `audit.md` ; deux tests non exécutés, un test qui consomme 54 % de la mesure de couverture |
| `project-management/architecture/api.md` | ❌ Non modifié depuis le 24/12 (`audit.md`) |
| Contrôle de composition en CI (`TASK-129`) | ❌ Non fait |

## 9. Fiabilité de cette revue

- **Aucune démonstration n'a été faite devant le Product Owner** : je n'ai ouvert aucun écran.
  Tout ce qui précède vient des rapports d'audit du 27/12/2026, de `git`, de `gh` et du fichier
  de suivi.
- Les quatre audits UX, UI, accessibilité et technique ont tous été joués par des sondes
  Panther jetables, avec les deux rôles cette fois (chef `U01`, directeur `U02`) ; la saisie du
  reste à faire n'a pas été rejouée par l'audit d'accessibilité.
- Je n'ai relancé ni tests, ni couverture, ni construction Docker : les chiffres sont ceux des
  rapports, à `0fb2d1d` et fichiers non commités à l'appui.
- Je n'ai lu ni `var/comptes-demo.txt` ni aucun secret.
- Les scores des audits sont chacun produit par un barème propre à son rapport, rédigé par
  l'agent qui l'a appliqué. Ils comparent mal d'un sprint à l'autre (périmètres changés).

## 10. Conclusion

**L'objectif « l'application ressemble à ses maquettes » n'est pas atteint ; l'objectif
« l'application se lit d'un coup d'œil » l'est sur l'accueil du chef et les graphiques de la
fiche, et pas ailleurs.** Les 24 points sont livrés, mais :

1. L'incrément fusionné **ne démarrait pas en production**, et personne n'avait de story pour
   s'en apercevoir. La correction existe ; sa preuve en CI n'existe pas encore.
2. Le sprint a **ressemblé sans fonder** : UI à 45/100, 61 contre 62 à barème égal. Il a posé
   une grille et des courbes sur un système qui n'a toujours pas d'échelle de tailles ni
   d'espacements.
3. Trois bloquants restent ouverts, dont deux sont des contradictions avec la spécification
   que le sprint a créées (B1, B2), pas des défauts d'écran.
4. Quatre écarts de maquette attendent le Product Owner (§7, 1 à 4).

Ce que je recommande au Product Owner de regarder en premier, par ordre : le garde-fou `prod`
en CI (le job doit tourner une fois), B2 (une ligne d'ADR ou un retour en arrière), puis la
question de fond du §1 — redresser par un système de jetons, ou continuer à composer écran par
écran.
