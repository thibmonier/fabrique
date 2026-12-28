# Design system

L'interface est un outil de gestion : navigation latérale sombre, barre supérieure, cartes et tableaux denses. Les valeurs sont dans `design/theme.css` ; aucune couleur n'est écrite en dur dans un composant.

Les couleurs actuelles viennent des maquettes validées. Elles doivent pouvoir changer en modifiant seulement le fichier de thème.

## Ordre de travail d'un écran

Décision du Product Owner du 26/12/2026, après que quatre écrans du sprint 3 ont été codés
sans référence. C'est une règle du projet, pas une préférence. Elle complète les règles déjà
en place : analyse avant le code (règle 01), TDD (règle 07), changement minimal (règle 24),
sécurité (règle 11), et les portes de `/bear-gate:check`.

Un écran passe par six étapes, dans cet ordre. Chacune produit quelque chose d'écrit, et
chacune est vérifiée par autre chose que la mémoire. Les trois audits se lancent à l'issue des
tâches du sprint et **avant** la revue et la rétrospective, dans l'ordre du tableau : ce que la
revue présente a donc déjà été audité.

| # | Étape | Produit | Ce qui la vérifie |
| --- | --- | --- | --- |
| 1 | **Conception fonctionnelle**, au regard des choix technologiques retenus | Story, critères d'acceptation Gherkin, critères par couche | `/bear-gate:check backlog` (INVEST), `docs/05` pour la pile |
| 2 | **Conception UX/UI**, en accord avec la conception fonctionnelle | Maquette dans `design/maquettes/`, thème clair **et** sombre | `scripts/ci/check-mockup-coverage.php`, Definition of Ready |
| 3 | **Développement et intégration de la maquette**, avec tests de vérification | Code, tests techniques, unitaires **et visuels** | PHPUnit, Panther dans les deux thèmes, PHPStan, Deptrac, couverture |
| 4 | **Audit UX/UI** | Rapport d'audit, écarts datés | `/bear-uiux:audit`, `/bear-uiux:a11y-audit` |
| 5 | **Audit technique et sécurité** | Rapport d'audit noté | `/bear-team:audit`, `/bear-symfony:check security` |
| 6 | **Audit Docker** | Rapport d'audit noté | `/bear-docker:debug`, `/bear-docker:optimize` |

### Étape 1 — la conception fonctionnelle précède l'UX

Ce que l'écran doit permettre se décide avant son dessin, et **au regard de la pile retenue** :
une interface qui se recalcule sans rechargement suppose Symfony UX et Live Components, un
tri partageable suppose qu'il voyage dans l'adresse. Choisir le dessin avant d'avoir tranché
cela fait dessiner un écran que la pile ne sait pas rendre.

### Étape 2 — la maquette suit la conception, et non l'inverse

**Tout écran nouveau existe d'abord en maquette**, en thème clair et en thème sombre, avant la
première ligne de code de cet écran. Une maquette est un document HTML autonome qu'on ouvre
dans un navigateur : styles en ligne, couleurs écrites en dur, aucune classe applicative. Elle
ne se génère pas depuis le code livré.

**Une maquette qui existe déjà n'est pas figée : elle s'adapte à la conception fonctionnelle.**
Quand la story et la maquette divergent, c'est la maquette qu'on reprend, puis le code qui suit
la maquette reprise. En cas de contradiction, la spécification l'emporte, et la contradiction
se signale au lieu de se trancher en silence.

- **La story nomme son fichier de maquette** dans son critère d'interface. Sans ce nom, la
  story ne passe pas `ready-for-dev` : c'est un critère de Definition of Ready, il bloque
  avant le code et non après.
- Le contrôle `scripts/ci/check-mockup-coverage.php` vérifie que le fichier nommé existe, que
  sa version sombre existe, et que les maquettes citées par le tableau ci-dessous sont sur le
  disque. Il tourne en intégration continue, au même titre que la couverture des scénarios.
- Une dérogation est **datée et motivée** dans ce contrôle. C'est de la dette rendue visible,
  pas une excuse : retirer une ligne est la façon de la payer.

### Étape 3 — les tests visuels font partie du développement

L'intégration de la maquette se vérifie **dans un vrai navigateur, dans les deux thèmes**, pas
à l'œil. `tests/Panther/` porte ces tests. Une story ne se ferme plus avec « conformité
visuelle non vérifiée » : soit un test d'écran la vérifie, soit l'écart est inscrit, daté, dans
le tableau des écarts enregistrés.

### Étapes 4 et 5 — deux audits, pas un seul

L'audit UX/UI et l'audit technique ne se remplacent pas. Le second note l'architecture, le
code, les tests et la sécurité ; il ne dit rien de la lisibilité d'un chiffre ni du parcours
au clavier. Les deux produisent des écarts datés.

### Ce que ce document doit être

**Il décrit des écrans, pas seulement des composants.** C'est ce qui manquait : un document qui
ne parlait que de composants n'a permis à personne de voir que quatre écrans naissaient sans
référence. Toute section nouvelle exige désormais soit une maquette, soit une décision datée du
Product Owner — comme celle du 26/12/2026 sur le thème clair par défaut. Une section qui décrit
du code déjà livré est un constat, et le dit.

### Écran, maquette, story

| Écran | Route | Maquette | Story |
| --- | --- | --- | --- |
| Connexion | `/connexion` | *aucune* | US-008 |
| Accueil du chef de projet | `/accueil` | `accueil-chef-de-projet.html` + `-sombre` (24/12). Régions attendues, dans l'ordre : le constat chiffré en titre (`3 alertes sur vos 4 projets`) ; **Alertes** (deux tiers, cinq au plus, chacune avec sa gravité en mot et en forme, son projet, son constat, sa règle et son seuil, et son lien d'action) ; **À faire cette semaine** (un tiers, une ligne par action avec son bouton, le premier en principal) ; la rangée de **quatre indicateurs** (dérive, marge à terminaison, facturé sur contrat, temps saisis) ; **Mes projets** | US-023 |
| Accueil du directeur | `/accueil` | `accueil-directeur.html` | US-025 |
| Liste des projets | `/projets` | **`dashboard-projets.html`** (24/12), tableau « Les 12 projets actifs » ; `liste-projets.html` + `-sombre` (26/12) | US-009 |
| Fiche projet | `/projets/{id}` | **`fiche-projet.html`** + `-sombre` (24/12) | US-010, US-005, US-006, US-007 |
| Saisie du reste à faire | `/projets/{id}` | **`point-hebdomadaire.html`** (24/12), bloc « 1. Reste à faire » ; `saisie-reste-a-faire.html` + `-sombre` (26/12) | US-011 |
| Échéancier | `/echeancier`, `/echeancier/{id}` | **`fiche-projet.html`** (24/12), carte « Échéancier » ; `echeancier-projet.html` + `-sombre` (26/12) | US-012 |
| Staffing | `/staffing`, `/staffing/{id}` | **`fiche-projet.html`** (24/12), carte de staffing ; `staffing-projet.html` + `-sombre` (26/12) | US-013 |
| Import et compte rendu | `/imports`, `/imports/{reference}` | *aucune* | US-003, US-004 |
| Coûts par profil | `/couts-profils` | *aucune* | US-005 |
| Point hebdomadaire | *à venir* | `point-hebdomadaire.html` | US-018, US-019, US-020, US-022, US-030 |
| Dashboard Projets | *à venir* | `dashboard-projets.html` | US-014, US-015 |
| Activité à 4 semaines | *à venir* | `dashboard-activite.html` **absente** | US-026 |
| Fil de notes | *à venir* | *aucune* | US-021 |
| Journal de coût du modèle | *à venir* | *aucune* | US-031 |
| Page de santé | `/sante` | *sans objet, page technique* | US-001 |

Les maquettes `dashboard-finance.html`, `dashboard-staffing.html` et
`fiche-projet-sombre-graphiques-sombres.html` ne portent aucun écran du périmètre : la
première et la deuxième sont des vues d'entité, la troisième est une variante de thème pour
les graphiques (US-017).

**Deux générations de maquettes, deux autorités.** Les maquettes validées le 24/12/2026 l'ont
été avant la moindre ligne de code : leur contenu fait référence, et un écart du code est un
défaut du code. Les maquettes du 26/12/2026, dessinées après coup pour les quatre écrans nés
sans référence, n'ont pas cette autorité : elles servent l'intégration, et là où elles
dépassent une maquette validée, c'est la maquette qui se corrige. Décision du Product Owner
du 26/12/2026. Quand aucune maquette validée ne porte l'écran, l'étape 1 de l'ordre de travail
s'applique : la conception fonctionnelle tranche, et la maquette suit.

### Écarts enregistrés

| Date | Écran | Écart | Décision |
| --- | --- | --- | --- |
| 26/12/2026 | Tous | L'application ouvre en thème clair même si le système est en sombre | Acceptée, `docs/01` l'emporte sur le comportement du sprint 2 |
| 26/12/2026 | Fiche projet | Le scénario « les graphiques gardent leur fond clair » n'est pas testé : aucun graphique n'existe | Reporté à US-017 |
| 26/12/2026 | Dashboard Projets | `dashboard-projets.html` n'a pas de version sombre, alors que la règle en exige une | À produire avant US-014 |
| 26/12/2026 | Activité à 4 semaines | `dashboard-activite.html`, nommée par US-026, n'existe pas | US-026 bloquée jusqu'à sa création |
| 26/12/2026 | Fil de notes, journal de coût | US-021 et US-031 portent un écran et ne nomment aucune maquette | Bloquées jusqu'à leur maquette |
| 26/12/2026 | Page utile sans alerte | `accueil-chef-de-projet.html` ne montre aucun état sans alerte, que US-024 exige | À ajouter à la maquette avant US-024 |
| 26/12/2026 | Connexion, import, coûts par profil | Écrans livrés aux sprints 1 et 2, avant la règle, sans maquette | Dérogation datée dans le contrôle ; maquettes à faire |
| 26/12/2026 | Liste des projets | La colonne « Atterrissage » écrit « — j » pour une valeur non calculable, au lieu de « non calculable » | Mesuré par `ProjectListScreenTest`, marqué incomplet, à arbitrer |
| 26/12/2026 | Les quatre écrans | Les contrastes sans texte ne sont pas testés (bordures de champs, WCAG 1.4.11), mesurés à 3,19:1 en clair par la maquette | Test à écrire |
| 26/12/2026 | Liste des projets | Le code rend cinq colonnes là où la maquette validée en porte onze (écarts L3, L4, L5, L6, L11) | Spécifié dans PRJ-01 et US-009 ; page partielle acceptée, le reste est du travail de sprint 4 |
| 26/12/2026 | Tous les écrans | La page empilait ses cartes sans composition, et une rangée de six cartes laissait 27 % de vide | **Clos le 26/12/2026** : grille unique, quatre cartes décidées (US-035) |
| 26/12/2026 | Fiche projet | Le code rend six cartes sans Facturé ni Avancement, et ni graphiques, ni échéancier, ni notes, ni bouton de point (écarts R3, R4) | Spécifié dans US-010 ; morceaux portés par US-012, US-017, US-018, US-021 |
| 26/12/2026 | Saisie du reste à faire | Le lot se saisit en texte libre, sans préremplissage ni total (écart R1) | Spécifié dans US-011 : liste fermée, prérempli, total. **U-01 (lot en texte libre) clos le 27/12/2026** : le Product Owner arbitre la liste fermée, écrite dans `docs/03` (« Lots admis »). Code à livrer au sprint 5 (TASK-156, TASK-157) ; d'ici là le texte libre reste accepté. La clôture ne porte ni sur le préremplissage ni sur le total |
| 26/12/2026 | Échéancier | Le montant du contrat n'est pas affiché (écart E3) | Spécifié dans US-012. À coder |
| 26/12/2026 | Accueil du chef de projet | Les quatre indicateurs n'ont pas leur mini-courbe : elle demande un historique hebdomadaire de l'atterrissage qui n'existe ni dans `docs/03` ni dans `historique_statuts` (même cause que l'écart L5 de la liste) | Aucune courbe tracée, aucun historique créé ; à reprendre quand l'historique sera spécifié |
| 26/12/2026 | Accueil du chef de projet | « Faire compléter les temps », « Clore une action échue » et le « / 40 j » de « Temps saisis » ne se calculent pas : `docs/03` les déclare illustratifs et interdit de les développer. L'indicateur affiche les jours saisis, sans attendu ; « À faire cette semaine » ne liste que les points hebdomadaires | `docs/03` l'emporte sur la maquette et sur TASK-120 ; à arbitrer par le Product Owner |
| 26/12/2026 | Accueil du chef de projet | La maquette liste deux points hebdomadaires à remplir pour Portail adhérents et Refonte intranet ; `docs/03` en laisse trois sans point (P006, P007, P011), aucun chez C01 : sur le jeu fictif, la colonne de C01 est vide | État vide écrit ; la maquette ne se reproduit pas à l'identique sur ces données |
| 26/12/2026 | Accueil du chef de projet | « Facturé sur contrat » : la maquette écrit 379 600 € et 59 %, l'oracle additionne 379 550 € et `docs/02` demande une décimale (58,7 %) | Chiffres du calcul ; la maquette se corrige |
| 26/12/2026 | Accueil du chef de projet | Le lien de la troisième alerte (dérive orange) est « Voir le projet » dans la maquette, « Revoir le reste à faire » pour la même règle en rouge ; le code lie la règle, pas la gravité. La règle est nommée dans la sous-ligne, ce que la maquette ne montre pas (US-023 l'exige) | Lien par règle ; à confirmer par le Product Owner |
| 26/12/2026 | Accueil du chef de projet | « Commencer » (point hebdomadaire) mène à la fiche du projet : l'écran de point (`point-hebdomadaire.html`) n'existe pas encore | À relier à US-018 |
| 26/12/2026 | Liste des projets | « Marge finale » (maquette validée) contre « Marge à terminaison » (`docs/02`) | **Contradiction signalée, non tranchée** : la règle 3 du CLAUDE.md donne la spécification gagnante, le Product Owner n'a pas confirmé |
| 26/12/2026 | Échéancier, staffing | Les en-têtes nom + pastille + méta sont transposés de l'en-tête de `fiche-projet.html` ; aucune maquette validée ne porte ces écrans | Motif adopté pour tout sous-écran d'un projet |
| 26/12/2026 | Staffing | Aucun test d'état vide ni de rôle directeur | Test à écrire |
| 26/12/2026 | Tous | Niveau d'accessibilité visé | **AA confirmé** : hors marché public, sans public à accessibilité renforcée. AAA hors périmètre |

## Cadre commun

Tous les écrans connectés partagent une coquille unique. Un écran qui la redéfinit
dérive de la maquette au premier changement : le cadre se décrit ici, et les gabarits
en héritent.

| Zone | Contenu |
| --- | --- |
| Navigation latérale | Nom du produit, puis les entrées autorisées, **chacune précédée d'une icône** décorative (`aria-hidden`) prise dans le jeu Lucide par Symfony UX Icons — jamais un tracé écrit à la main, qui n'aurait ni la qualité ni la lisibilité d'un jeu entretenu. Une entrée que le profil ne peut pas utiliser est absente, jamais désactivée. |
| Barre supérieure, à gauche | Champ de recherche d'un projet ou d'un client, qui filtre le portefeuille déjà restreint aux droits de la personne. |
| Barre supérieure, au centre | Rappel de l'origine des données : « Données fictives », suivi de la date et de l'heure du dernier import, au format « import du 18/01 à 06:00 ». C'est le libellé des maquettes validées le 24/12/2026 et ce qu'exige INT-02 ; sans aucun import, la mention le dit. |
| Barre supérieure, à droite | Bascule clair / sombre, puis la personne connectée : **avatar à initiales, nom, profil**, puis **se déconnecter**. Aucune maquette ne porte la déconnexion ; la règle 11 (A07, « sessions invalidées à la déconnexion ») l'exige, et le cadre la rend donc disponible partout. |
| Contenu | Un titre de page unique, et un fil d'Ariane dès qu'un écran est atteint depuis un autre. **Son parent est l'entrée de menu dont l'écran dépend**, pas l'accueil : `Projets › <projet>`, puis `Projets › <projet> › Échéancier`. Aucune maquette validée le 24/12/2026 ne porte de fil d'Ariane, y compris la fiche atteinte depuis la liste : la règle vient d'ici, et la hiérarchie des routes la rend vérifiable. |

## Chiffres et couleur

Un chiffre porte la couleur de ce qu'il signifie, jamais de sa seule apparence.

| Cas | Traitement |
| --- | --- |
| Seuil franchi (`docs/02`) | La couleur du statut atteint, avec sa forme et son libellé. |
| Perte : marge négative, résultat négatif | `--color-critical`, le signe restant écrit. |
| Écart favorable, même négatif | Aucune couleur d'alerte. |
| Valeur non calculable | Pas de couleur de statut : un motif et la correction à faire. |

**Un signe ne dit pas si la nouvelle est bonne.** Une dérive de −8 % signifie que le
projet consomme moins qu'il n'a vendu : la peindre en rouge dirait l'inverse de ce
qu'elle vaut. C'est le sens du chiffre qui décide de sa couleur, jamais son signe.

Une valeur neutre ne reçoit aucune couleur. Colorer tous les chiffres revient à n'en
signaler aucun, et la couleur n'est jamais le seul signal : elle accompagne un
libellé ou une forme.

## Principes

- Un écran répond à une question principale, visible sans défilement à 1 440 px de large.
- Le titre d'une carte ou d'un graphique énonce le constat : « Trois projets dépassent leur budget de plus de 10 % ».
- Un indicateur affiche sa valeur, sa référence et, si utile, sa tendance.
- Un grand graphique est réservé à une évolution, une comparaison ou une répartition.
- La couleur d'accent sert à l'action principale et à la sélection. Elle ne signale jamais une alerte.
- La couleur n'est jamais le seul signal.

## Statuts

| Statut | Libellé | Forme | Usage |
| --- | --- | --- | --- |
| Rouge | Critique | Losange | Seuil critique franchi |
| Orange | À surveiller | Triangle | Seuil d'attention franchi |
| Vert | Sous contrôle | Rond | Aucun seuil franchi |

## Composition

Une page se compose de régions, pas d'une pile verticale. Trois règles, déclarées une
seule fois dans la feuille de style et partagées par tous les écrans.

| Règle | Valeur | Pourquoi |
| --- | --- | --- |
| Rangée d'indicateurs | Colonnes de 220 px au minimum, qui remplissent la largeur | Quatre cartes tiennent sur une ligne pleine ; trois aussi, sans trou à droite |
| Carte à hauteur de contenu | `align-items: start` | Sans lui, la grille étire chaque carte à la plus haute de sa rangée : 27 % de vide mesuré le 26/12/2026 |
| Deux tiers / un tiers | `2fr` et `1fr`, repli en une colonne sous 1100 px | La découpe des maquettes validées le 24/12/2026 |

Une carte d'indicateur seule est bornée à 360 px : un chiffre unique étalé sur toute la
largeur se lit comme une erreur, pas comme une emphase. Sous 640 px, la rangée passe à une
colonne et aucune page ne défile latéralement, tableaux exceptés.

Les classes `figures`, `kpis`, `billing-figures` partagent la même déclaration : une
composition se change à un seul endroit, comme une règle de calcul.

## Titres : constat ou description

**Un titre de page et un titre de graphique énoncent un constat**, chiffré quand il y a un
chiffre : « Il manque 23 j de staffing sur 8 semaines », « 3 alertes sur vos 4 projets ».
Un écran sans rien à signaler le dit tout de même : « Aucune échéance en retard ». Le
chiffre vient du calcul, jamais d'un texte figé.

**Un titre de carte posée sur un tableau reste descriptif** : « Mes projets (12) », « Les
12 projets actifs ». Il nomme ce que la carte contient ; le constat est déjà en haut de la
page et ne se répète pas.

Cette distinction manquait le 26/12/2026, et son absence a produit le même jour deux
corrections opposées : des titres-constats retirés de cartes de tableau, et des titres de
page laissés à l'état d'étiquette.

## Typographie et espacements

La police est **Plus Jakarta Sans**, celle des maquettes, hébergée par le projet
dans `assets/fonts/` et jamais chargée depuis un tiers : une requête extérieure de
moins, une démonstration utilisable hors ligne, et aucune adresse d'utilisateur
remise à un service tiers. Fichier variable, licence SIL Open Font 1.1, dont le
texte accompagne le fichier.


| Élément | Valeur |
| --- | --- |
| Police | Plus Jakarta Sans, graisses 400, 500, 600, 700 (licence OFL, à héberger avec l'application) |
| Titre de page | 26 px, 700 |
| Titre de carte | 16 px, 700 |
| Valeur d'indicateur | 28 px, 700 |
| Texte courant | 14 px |
| Texte secondaire | 12,5 px |
| Écart entre cartes | 18 px |
| Marge intérieure d'une carte | 20 px |
| Rayon des cartes, des boutons | 12 px, 8 px |
| Hauteur minimale d'une zone cliquable | 44 px |

## Composants à construire

| Composant | Variantes |
| --- | --- |
| Pastille de statut | Critique, à surveiller, sous contrôle, neutre |
| Carte d'indicateur | Avec ou sans tendance, avec ou sans statut |
| Tableau | Tri, ligne cliquable, défilement horizontal, état vide |
| Mini-courbe | Avec ligne de référence |
| Barres horizontales, barres empilées, courbe, nuage de points | Thème clair et sombre |
| Bouton | Principal, secondaire, désactivé |
| Champs | Texte, nombre, choix, zone de texte, choix segmenté |
| Bloc de décision | Arbitrage, intervention, décision, analyse manquante |
| Message | Succès, erreur, données anciennes |

## Graphiques

- Une seule échelle verticale par graphique.
- Libellé direct quand il y a la place, légende sinon.
- Valeur exacte au survol et au clavier.
- Tableau des données accessible depuis chaque graphique.
- Dans le thème sombre, les graphiques gardent leur fond clair par défaut (DES-03).
- Un graphique est écrit par le serveur en SVG inline, sans script ni bibliothèque. Son titre énonce un constat chiffré par le calcul, son `aria-label` le répète avec les chiffres, et un tableau « Voir les données du graphique » donne les mêmes valeurs en texte (US-036).
- Sans donnée à tracer, la carte reste, dit pourquoi et ce qui fera apparaître le graphique.
- La courbe de consommation s'arrête à la date de référence : la maquette prolonge le consommé jusqu'à l'atterrissage à une date de fin qu'aucune donnée ne porte. Question ouverte de US-036 pour le Product Owner.
- Les pastilles du staffing, posées sur la surface de la page, lisent les jetons `--mark-*` : un jeu par thème, mesuré dans le navigateur (3:1 au moins pour le ferme et le provisoire, même ordre de contraste en clair et en sombre).

## Accessibilité

Niveau visé : **WCAG 2.2 AA**, confirmé par le Product Owner le 26/12/2026 : le contexte n'est ni un marché public, ni un public demandant une accessibilité renforcée. Le niveau AAA n'est donc pas un objectif, et un constat qui ne relève que de AAA — contraste de texte à 7:1, cibles de 44 px — est hors périmètre, non un écart.

Points à contrôler sur chaque écran : navigation au clavier, focus visible, contraste du texte à 4,5:1, libellé de chaque champ, tableaux avec en-têtes, respect de la réduction des animations.

## Adaptation

Le poste de travail est prioritaire. Le point hebdomadaire et les notes doivent aussi être utilisables à 390 px de large.

## Limites des maquettes

- Ce sont des pages statiques : les filtres et formulaires ne font rien.
- Dans les maquettes, l'entrée « Projets » du chef de projet ouvre la version du directeur. L'application doit la limiter à ses projets.
- Le thème sombre n'est dessiné que pour deux écrans. Les autres suivent `theme.css`.
- Les maquettes chargent la police depuis Google Fonts ; l'application l'hébergera elle-même.

## Thème par défaut et choix conservé

- L'application ouvre en **thème clair**, quel que soit le réglage du système (`prefers-color-scheme`). Décision du Product Owner du 26/12/2026 (US-016, FR-030). Raison : un outil de pilotage s'ouvre dans le thème de ses maquettes, pas dans celui du système d'exploitation ; deux utilisateurs ne voient pas deux produits différents selon leur poste.
- Le thème sombre n'est appliqué que sur choix explicite de l'utilisateur (choix segmenté, DES-02). Ce choix est conservé par navigateur (`localStorage`, le nom du thème seul) et réutilisé aux visites suivantes.
- Une préférence absente, illisible ou inconnue donne le thème clair, sans message d'erreur.
- **Scénario reporté à US-017** : « Les graphiques ne suivent pas le thème sombre » (DES-03). Aucun graphique n'existe encore dans l'application ; un test écrit aujourd'hui passerait sans son objet. US-016 n'est donc couverte que par quatre scénarios sur cinq, vérifiés dans un vrai navigateur (`tests/Panther/ThemeTest.php`).

## Tableaux : état vide et valeur non calculable

Ajouté avec la liste des projets (US-009). L'écran a révélé deux cas que le cadre commun ne décrivait pas.

### État vide

- Quand il n'y a aucune ligne, **aucun tableau n'est affiché**, pas même ses en-têtes : une phrase explique pourquoi et ce qui fera apparaître des lignes (« Aucun projet ne vous est attribué pour le moment… »).
- « Aucune ligne » veut dire aucune donnée, pas aucune ligne d'un seul genre. Un tableau dont les
  lignes de personnes sont vides mais dont le besoin est déclaré **porte toujours une donnée** : la
  phrase d'état s'affiche, les lignes de besoin restent, et c'est l'en-tête des lignes absentes qui
  disparaît — jamais un en-tête « Personne » au-dessus de rien. Précision du 26/12/2026, née de
  l'écart S11 : la règle générale, prise au mot, aurait caché le besoin non couvert que US-013 existe
  pour montrer.
- Une recherche sans résultat n'a pas le même texte qu'un périmètre vide : dire « aucun projet ne vous est attribué » à quelqu'un qui vient de chercher laisserait croire que ses projets ont disparu.
- Le texte est du texte courant, couleur secondaire, sans pastille ni icône.

### Valeur non calculable dans un tableau

- La cellule écrit « non calculable » en toutes lettres. Jamais « 0 », « — » seul ou une cellule vide : un zéro serait un chiffre faux.
- Elle n'a **pas de couleur de statut** : la valeur n'a pas de sens à colorer. Le motif de correction attendu (« Corriger les jours vendus du projet. ») est écrit sous la valeur, en texte secondaire.
- La pastille de santé de la ligne reste celle que calcule l'application. Un projet dont les jours vendus valent zéro est au moins orange (docs/02, cas limites).
- Dans un tri, une valeur non calculable vient **après** toutes les valeurs calculées, quel que soit le sens du tri. Elle n'est jamais classée comme un zéro.

### Tri

- Un en-tête triable est un lien : il s'atteint au clavier et s'active avec Entrée. La colonne triée porte `aria-sort` et son tri est dit aux lecteurs d'écran.
- Le tri choisi est dans l'adresse (`?tri=jalon`) : il se partage et le bouton Précédent y revient. Un tri inconnu est refusé, pas ignoré.
