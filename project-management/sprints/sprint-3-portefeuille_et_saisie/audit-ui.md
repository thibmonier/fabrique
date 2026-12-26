# Audit UI et design system — sprint 3

Date : 26/12/2026. Base : `5d86f2c`. Périmètre : `/projets` (US-009), `/echeancier/{id}` (US-012), `/staffing/{id}` (US-013), la saisie du reste à faire sur `/projets/{id}` (US-011), et le cadre commun (`templates/_shell.html.twig`, `templates/acces/layout.html.twig`). Rien n'a été corrigé. Les écarts déjà listés dans `ecarts-maquettes.md` ne sont pas répétés ; ils sont cités par leur identifiant quand un constat les recoupe.

## 1. Comment l'audit a été fait, et ce qui n'a pas pu l'être

**Faite :**
- Lecture de `CLAUDE.md`, de `docs/04` en entier, de `design/theme.css`, de `assets/styles/app.css` (191 lignes), des gabarits Twig des quatre écrans et du cadre, du contrôleur Stimulus `theme_controller.js`.
- **Recherche mécanique de couleurs en dur** : `grep -E '#[0-9a-fA-F]{3,8}\b'`, `rgb(a)/hsl(a)/oklch/color-mix(`, noms de couleurs CSS, `style=`, `fill=`, `stroke=`, `<svg` sur `assets/`, `templates/`, `src/`, `config/`, `public/`. Le dossier `assets/controllers/` ne contient que deux contrôleurs JavaScript, sans aucune couleur.
- Pile jetable `fabrique-ui` (port 18043), schéma migré, jeu fictif chargé, comptes de démonstration créés, `asset-map:compile` lancé, puis pile supprimée par `down -v`.
- Écrans vus dans Chrome (compte du directeur), clair et sombre, 1 440 px ; contrastes des éléments sans texte mesurés par script dans la page.
- **Mesure du responsive avec Chromium headless de la pile** (Panther, hors tests du dépôt) : 4 écrans × 2 thèmes × 4 largeurs (1 440, 1 024, 768, 390 px) ; débordement horizontal, hauteur du menu, cibles de moins de 44 px ; captures consultées pour 390 px et 1 440 px.
- Comptes de valeurs distinctes : lus dans `app.css` (source, donc exhaustif) et, pour la typographie, confirmés sur `/projets` par les styles calculés dans le navigateur.

**Non vérifié :**
- **Compte du chef de projet** : seul le directeur a servi. Les écrans sont identiques à la restriction de périmètre près ; aucune différence visuelle attendue, non constatée.
- **États non produits par le jeu fictif** (état vide, valeur non calculable, retard critique, saisie refusée en direct) : jugés sur le gabarit et le CSS, pas à l'écran. `ecarts-maquettes.md` §1 les avait déjà classés ainsi.
- **Survol, `:active`, état de chargement du composant Live** : le CSS n'en définit pas ; je n'ai pas piloté la souris pour le confirmer visuellement, la conclusion vient de la feuille de styles.
- **Pages d'import, coûts par profil, connexion, accueil** : hors périmètre, sauf pour le cadre qu'elles partagent.
- **Comparaison pixel à pixel aux maquettes** : déjà faite par `ecarts-maquettes.md` ; non refaite. Mes captures à 390 px comparent au CSS, pas à une maquette mobile (il n'y en a pas, `docs/04` n'en exige que pour le point hebdomadaire).
- **Largeur 390 px via le navigateur du poste** : la fenêtre ne se réduit pas au-dessous d'environ 1 400 px avec l'extension Chrome ; d'où le Chromium headless.
- Artefact de mesure à ignorer : sur mes captures sombres à 1 440 px, la bascule affiche « Clair » actif, parce que mon script a posé `data-theme` sans passer par le contrôleur. Ce n'est pas un défaut de l'application.

## 2. Relevé des couleurs en dur

**Compte exact : 1 couleur en dur dans le code de l'application.**

| # | Fichier : ligne | Valeur | Jeton qui aurait dû servir | Remarque |
| --- | --- | --- | --- | --- |
| 1 | `templates/base.html.twig:7` | `fill=%22%23fff%22` (`#fff`, dans l'icône de l'onglet encodée en data-URI) | `--color-on-accent`, ou `--color-surface` | **Fichier mort** : aucun gabarit ne l'étend (`grep -rn "base.html.twig" src config templates` ne trouve rien) ; `_shell.html.twig` et `health.html.twig` sont autonomes. C'est un reste du squelette Symfony (titre « Welcome! », icône « sf » sur emoji). Une data-URI SVG ne peut de toute façon pas lire une variable CSS. |

Ce qui a été cherché et **n'existe pas** : aucune valeur hexadécimale, aucun `rgb()`, `hsl()`, `oklch()`, `color-mix()`, aucun nom de couleur CSS (le seul mot approchant est `transparent`, `app.css:132`, qui n'est pas une teinte), aucun `style=` en ligne dans les 19 gabarits, aucune couleur dans les deux contrôleurs Stimulus, aucune couleur dans `src/`. Les neuf icônes Lucide du dépôt (`assets/icons/lucide/`) ne portent que `stroke="currentColor"` et `fill="none"`, et héritent donc la couleur du texte. Les 92 lignes de `design/theme.css` contiennent toutes les valeurs.

Hors décompte (valeurs de `public/assets/theme-*.css`) : fichier généré par `asset-map:compile`, copie de `design/theme.css`.

**Verdict sur la promesse « changer le thème en changeant un seul fichier » : elle tient pour les couleurs.** Réserve, importante : elle tient parce que les stories ont **détourné des jetons existants** quand il en manquait un, ce qui la fragilise sans l'enfreindre (voir §3). Changer la teinte d'un jeton fait changer, ailleurs, une chose qu'on n'attendait pas.

Quatre détournements relevés :

| Fichier : ligne | Usage | Jeton employé | Défaut |
| --- | --- | --- | --- |
| `app.css:176-178` | Bordure des pastilles ferme, provisoire, absence (staffing) | `--chart-1`, `--chart-3`, `--chart-neutral` | Jetons **de graphique**, non thémés (« palette claire par défaut dans les deux thèmes », DES-03). Ce ne sont pas des graphiques. |
| `app.css:32` | Nom du produit dans le menu | `--color-on-accent` | Le menu n'est pas sur un fond d'accent ; il fallait un « texte de menu fort ». |
| `app.css:31` | Entrée de menu survolée ou active | `--color-accent-soft` + `--color-accent-text` | Les teintes sont celles d'un fond clair posées sur un menu sombre : fond rose pâle, texte `#B32256`. Cela marche (5,50:1) mais le menu n'a pas ses propres jetons d'état. |
| `app.css:109` | Séparateur « › » du fil d'Ariane | `--color-border` | 1,21:1 sur le fond : le séparateur est invisible. Non bloquant (décoratif), mais c'est le même jeton qui sert de trait fin et de bordure de champ. |

## 3. Jetons manquants, et ce que les stories ont inventé

| Besoin | Ce que `theme.css` offre | Ce qui a été fait sur place | Où |
| --- | --- | --- | --- |
| **Bordure de champ** (WCAG 1.4.11, 3:1) | `--color-border` : **1,25:1** sur `--color-surface-alt` en clair, 1,32:1 en sombre | Rien. Les champs de saisie du reste à faire, de recherche, de connexion et d'import gardent 1,25:1. La maquette de saisie a employé `--chart-axis` (3,03:1) à la place ; **le code ne l'a pas repris**. Recoupe `docs/04`, « Écarts enregistrés » (contrastes sans texte, 3,19:1 mesuré par la maquette) | `app.css:66,100,123` |
| **Bordure de la bascule clair/sombre** | idem, 1,21:1 | Rien | `app.css:110` |
| **États du menu latéral** (survol, actif, texte fort, titre de section) | `--color-nav`, `--color-nav-border`, `--color-nav-text` seulement | Détournement de `--color-accent-*` ; `opacity: .75` écrit en dur pour le titre de section | `app.css:31,32,96` |
| **Teintes de la pastille de staffing** (ferme, provisoire, absence), clair et sombre | aucune | Jetons de graphique, **non thémés**. Mesuré : en clair, la bordure d'absence est à 1,58:1 ; en sombre, la même bordure (`#C9CDDC`) est à **11,52:1** sur la carte, donc plus visible que la pastille ferme (3,84:1) : la hiérarchie s'inverse | `app.css:176-178` |
| **Anneau de focus** | `--color-accent-text` | Employé tel quel, global ; correct (3,18:1 sur le menu en clair, 5,88:1 sur le fond, 9,43:1 sur le menu en sombre) mais sans jeton propre | `app.css:22` |
| **Ombre** | aucun jeton | Deux ombres de 1 px écrites en ligne, qui imitent une bordure (`0 0 0 1px`) | `app.css:112,133` |
| **Échelle d'espacement et de taille de police** | seulement `--gap-cards` (18), `--padding-card` (20), `--target-min` (44) | Valeurs littérales partout, voir §4 | tout `app.css` |
| **Fond d'état au survol d'une ligne** | `--color-surface-alt` | Employé, correct, mais uniquement sur la liste des projets | `app.css:155` |
| **Rayon des pastilles de 9 px** (bascule de thème) | `--radius-chip` (6), `--radius-control` (8) | `9px` littéral | `app.css:110` |

Les jetons de forme (`--radius-*`, `--gap-cards`, `--padding-card`, `--target-min`) **sont** employés : 14 usages de rayons via `var(--radius-*)`, 5 de `var(--target-min)`. C'est ce qui manque pour la typographie et l'espacement qui produit la dispersion mesurée ci-dessous.

## 4. Cohérence visuelle, chiffrée

Source : `assets/styles/app.css` (exhaustif) ; vérifié dans le navigateur sur `/projets` (clair), où l'on retrouve 7 tailles et une seule famille.

| Dimension | Mesure | Référence `docs/04` | Jugement |
| --- | --- | --- | --- |
| **Familles** | 1 (Plus Jakarta Sans, hébergée) | 1 | Conforme |
| **Graisses employées** | 4 (400, 500, 600, 700) | 4 | Conforme |
| **Tailles de police distinctes** | **9** : 11,5 / 12 / 12,5 / 13 / 14 / 16 / 20 / 26 / 28 px | 5 listées (26, 16, 28, 14, 12,5) | **4 tailles hors document** : 11,5 (titre de section du menu), 12 (pastille, rôle), 13 (étiquette de chiffre, bascule, termes du calcul), 20 (chiffres de l'échéancier). 12 / 12,5 / 13 sont trois tailles à 0,5 px d'écart. |
| **Valeurs d'espacement distinctes** (`padding`, `margin`, `gap`) | **18** en pixels (2, 3, 4, 6, 7, 8, 9, 10, 12, 14, 16, 18, 20, 24, 26, 28, 32, 36) + 2 jetons | Seuls 18 et 20 sont écrits | **Pas d'échelle.** 12 px domine (21 usages), puis 8 (13), 10 (11). 3, 7, 9, 26, 28, 36 sont des valeurs isolées. |
| **Rayons** | 3 jetons (12, 8, 6) + `9px` littéral + `50%` (avatar, pastille ronde) | 12 et 8 | Quasi conforme ; 1 littéral |
| **Ombres** | 2, toutes en anneau de 1 px | non décrit | Cohérent : pas d'ombre portée |
| **Hauteurs de champ et de bouton** | `--target-min` 44 px ; **38 px** (recherche), **36 px** (bascule de thème), 34 px (avatar) | 44 minimum | Voir plus bas |
| **Icônes** | 9 icônes Lucide (`ux_icon('lucide:…')`), 13 appels, **0 SVG dessiné à la main** dans les gabarits | « jamais un tracé écrit à la main » | **Conforme.** Les formes des pastilles de statut (losange, triangle, rond) sont dessinées en CSS (`clip-path`), comme l'exige `docs/04` pour les statuts ; ce ne sont pas des icônes. Les séparateurs « › » et « — » sont du texte. |
| **Cibles de moins de 44 px** (interactives, mesurées) | 4 à 5 par page : champ de recherche (38), les deux boutons de la bascule (36), avatar (34, non interactif) | 44 | Mineur, déjà sous le seuil de 24 px de WCAG 2.5.8 AA mais pas sous celui de `docs/04` |

La feuille forme **encore un système pour les couleurs et les formes, et déjà une pile de couches pour le reste** : chaque story a ajouté son bloc en fin de fichier (`US-009` l. 149, `US-012` l. 159, `US-013` l. 169, `US-011` l. 181) sans toucher aux précédents, et trois quarts des valeurs de police et d'espacement sont des littéraux nouveaux. Traces de la superposition :
- **Deux systèmes de message coexistent** : `.message-error`/`.message-warning` (connexion, erreur, `app.css:57-58`) et `.message.error`/`.warning`/`.ok` (import, saisie, `app.css:124-126`). Mêmes couleurs, deux noms. La saisie du reste à faire emploie la seconde forme ; il n'existe **aucune variante `-ok`** de la première.
- **Règles redéfinies** : `.nav a` (l. 30 et 97), `.topbar` (l. 34 et 98), `.num` (l. 45 et 191), `.theme a` et `.theme button` (l. 111 et 132, la seconde remplaçant la première), `.remaining-work caption` redéfinit `caption` (l. 122 et 190).
- Un titre de carte de tableau est un `h2` (liste, staffing), un `caption` visible (saisie), ou un `h2` + `caption` masqué (échéancier) : trois façons pour une chose.
- `.billing-figures dd` introduit un « chiffre » de 20 px alors que `.figure-value` fait 28 px : deux composants de chiffre sur deux écrans.

## 5. États manquants, par composant

« ✓ » = défini dans `app.css` ; « ✗ » = absent. Jugé sur la feuille ; le focus est global.

| Composant | Survol | Focus | Actif | Désactivé | Chargement | Erreur | Vide |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Bouton `.btn` (Enregistrer, Se déconnecter) | ✗ | ✓ (global) | ✗ | ✗ | **✗** (la saisie est enregistrée sans recharger la page : aucun retour pendant l'appel) | — | — |
| Champ `.field input`, `select`, recherche | ✗ | ✓ (global) | — | ✗ | — | ✓ seulement dans la saisie (`aria-invalid`, bordure critique 2 px) ; **✗** à la connexion et à l'import | — (pas de style de `placeholder`) |
| Entrée de menu `.nav a` | ✓ | ✓ | ✓ (`aria-current`) | — | — | — | — |
| Bascule de thème `.theme button` | **✗** | ✓ | ✓ | — | — | — | — |
| Lien d'en-tête de tri | ✓ | ✓ | ✓ (`aria-sort`) | — | — | — | — |
| Ligne de la liste des projets | ✓ (fond, mais **la ligne n'est pas cliquable**, cf. L1) | — | — | — | — | — | ✓ (phrase) |
| Lignes de l'échéancier et du staffing | ✗ | — | — | — | — | — | ✓ (phrase) |
| Pastille de statut et de staffing | — | — | — | — | — | ✓ (couleur + forme + mot) | — |
| « Voir le calcul » (`details`) | ✗ | ✓ | ✓ (`open`) | — | — | — | — |
| Message `.message` | — | — | — | — | — | ✓ | — |

États manquants qui comptent : le **bouton sans survol ni état actif** (il ne réagit pas à la souris) et le **bouton Enregistrer sans état de chargement** ; le **champ sans bordure lisible** ; la **bascule de thème sans survol**.

## 6. Responsive

Mesuré (Chromium headless, directeur, clair et sombre identiques) :

| Écran | 1 440 | 1 024 | 768 | 390 |
| --- | --- | --- | --- | --- |
| Liste des projets | tient | tient | tient, le tableau défile | **page de 614 px pour 390 : défilement horizontal de toute la page** |
| Échéancier | tient | tient | tient | tient, le tableau défile |
| Staffing | tient | tient, le tableau défile | tient, le tableau défile | tient, le tableau défile |
| Saisie du reste à faire | tient | tient | tient | tient |
| **Début du contenu sous la barre** | 69 px | 123 px | **517 px** | **622 px** |

- **Le menu latéral devient un bandeau vertical de 378 à 394 px de haut** sous 720 px (`@media (max-width: 720px) { .nav { flex-basis: 100% } }`) : les six entrées s'empilent avant la barre supérieure et le titre. À 390 px, le titre de la page commence à 622 px du haut, sous la première hauteur d'écran. À 768 px (tablette), c'est 517 px. `docs/04` dit que le poste de travail est prioritaire ; un dégradé qui rejette le titre sous la ligne de flottaison n'est pas un dégradé, c'est une page où il faut défiler pour apercevoir ce qu'elle contient.
- **Défilement horizontal de la liste à 390 px** : le tableau est bien dans `.table-scroll`, mais `scrollWidth` de la page est 614. Éléments qui dépassent : les `span.sr-only` des liens de tri, `position: absolute` sans ancêtre positionné (`app.css:24`, posé dans `thead th a`), qui s'ajoutent à la largeur de la page malgré le conteneur de défilement. Cause probable, non testée par correctif (je ne corrige pas).
- À 1 024 px, la barre supérieure passe sur deux lignes (123 px au lieu de 69) : le champ de recherche, la mention des données, la bascule, l'identité et le bouton ne tiennent pas sur une ligne.
- Les tableaux de staffing défilent horizontalement comme prévu (huit colonnes) ; l'échéancier et la saisie se replient sans défaut.
- Aucun test ne regarde la largeur d'écran : `tests/Panther/` mesure des contrastes, pas des largeurs.

## 7. Les deux thèmes

Les composants ajoutés par les quatre stories passent tous par des jetons thémés : **aucun composant n'a été livré sans sa variante sombre** (couleurs, fonds, bordures). Défauts, tous liés aux jetons détournés (§2, §3) :
- **Staffing, sombre** : les bordures de pastille emploient des jetons de graphique, qui ne suivent pas le thème. La hiérarchie des trois traits s'inverse (absence 11,52:1, ferme 3,84:1, provisoire 5,40:1). Le sens reste porté par le mot, le trait et la trame : majeur seulement par le principe, pas par la lisibilité (les textes passent, 8,35 à 16,07:1).
- **Bascule de thème** : fond `--color-bg` dans le bouton, qui disparaît presque sur la barre sombre (1,07:1 entre le fond du champ et celui de la barre).
- **Champ de recherche** : 1,41:1 de bordure en sombre, comme en clair (1,25:1).
- **Bouton principal** : 4,53:1 en clair (texte blanc sur accent), 4,03:1 en sombre contre la carte pour le **contour** du bouton (non-texte, < 3:1 non atteint ; le bouton a un fond plein donc visible, non bloquant).

Les contrastes de **texte** sont mesurés par `tests/Panther/` (5,66 à 18,91) : non refaits.

## 8. Problèmes classés

### Bloquant

Aucun. La promesse du thème unique tient, tous les écrans sont lisibles dans les deux thèmes, les icônes viennent toutes de Lucide.

### Majeur

| # | Problème | Remédiation |
| --- | --- | --- |
| M1 | **Menu latéral en pile de 380 à 394 px sous 720 px** : le titre et le contenu commencent à 517 px (768 px de large) et 622 px (390 px). | Replier le menu sous 720 px (bandeau d'une ligne, défilement horizontal, ou bouton qui l'ouvre) ; mesurer la hauteur dans un test d'écran. |
| M2 | **La liste des projets déborde de 224 px à 390 px** (page de 614 px pour 390), par les `.sr-only` des liens de tri. | Ancrer `.sr-only` (`position: relative` sur les cellules, ou conteneur du tableau) ; ajouter une assertion `scrollWidth <= innerWidth` à 390 px dans `ProjectListScreenTest`. |
| M3 | **Bordures de champs à 1,25:1 en clair, 1,32:1 en sombre** (WCAG 1.4.11, 3:1 exigé), sur les champs de saisie, de recherche, de connexion et d'import. Recoupe l'écart déjà enregistré dans `docs/04` (« Test à écrire »). | Créer un jeton `--color-field-border` (≥ 3:1 sur `--color-surface-alt`, clair et sombre) dans `theme.css`, l'employer pour `input`, `select`, la bascule ; décision du Product Owner sur la teinte. La maquette a employé `--chart-axis` en substitut (3,03:1) : à entériner ou à remplacer. |
| M4 | **Jetons de graphique employés pour des pastilles de l'interface** : trois couleurs non thémées, hiérarchie inversée en sombre. | Créer trois jetons `--color-staff-*` dans `theme.css`, avec leur variante sombre ; retirer `--chart-*` de `app.css`. |
| M5 | **Pas d'échelle de typographie ni d'espacement** : 9 tailles (4 absentes du document) et 18 espacements littéraux ; le prochain écran en ajoutera. Le système de jetons existe seulement pour la couleur et la forme. | Ajouter à `theme.css` une échelle de tailles (`--text-xs … --text-xl`) et d'espacements (`--space-1…`) ; ramener 12 / 12,5 / 13 à deux valeurs ; mettre à jour `docs/04` d'abord (règle 3 du projet). |

### Mineur

| # | Problème | Remédiation |
| --- | --- | --- |
| m1 | **Deux systèmes de message** (`message-error` et `message error`). | N'en garder qu'un, avec variantes `-ok`, `-warning`, `-error`. |
| m2 | **Règles dupliquées dans `app.css`** (`.nav a`, `.topbar`, `.num`, `.theme a/button`, `caption`). | Fusionner à la source, à l'occasion de M5. |
| m3 | **Bouton sans survol, état actif, désactivé ni chargement** ; la saisie Live n'a aucun retour visuel pendant l'enregistrement. | Définir les états du bouton ; style de `[data-loading]` (le composant Live le pose). |
| m4 | **Pas de survol sur la bascule de thème**, les lignes de l'échéancier et du staffing, ni sur « Voir le calcul ». | Survol commun aux tableaux et aux contrôles. |
| m5 | **Cibles de 34 à 38 px** : recherche (38), bascule de thème (36). | `min-height: var(--target-min)` ou décision datée d'une taille compacte pour la barre supérieure. |
| m6 | **Barre supérieure sur deux lignes à 1 024 px.** | Réduire la largeur minimale du champ de recherche (`min-width: 220px`) ou replier la mention des données. |
| m7 | **`.nav-section` en `opacity: .75`** écrit en dur, plutôt qu'un jeton de texte de menu atténué. | Jeton `--color-nav-text-muted`. |
| m8 | **`templates/base.html.twig` est mort** : squelette Symfony avec la couleur en dur n° 1, le titre « Welcome! » et l'icône « sf ». | Le supprimer. `_shell.html.twig` ne déclare aucune icône d'onglet (404 sur `/favicon.ico`) : en choisir une. |
| m9 | **Séparateur de fil d'Ariane à 1,21:1** (invisible). | Employer `--color-text-muted`. |
| m10 | **Chiffres à deux tailles** (`.figure-value` 28 px, `.billing-figures dd` 20 px). | Une taille de chiffre, ou décider les deux et les documenter. |
| m11 | **Aucun test de largeur d'écran** dans `tests/Panther/`. | Ajouter 390 px et 768 px aux tests d'écran (cf. étape 3 de la règle du projet). |

## 9. Score : 62 / 100

**Méthode.** Sept critères pondérés ; chaque critère part de son maximum, on retire des points pour chaque défaut constaté, la perte étant écrite en face.

| Critère | Poids | Retraits | Note |
| --- | --- | --- | --- |
| Couleurs en dur et usage des jetons | 25 | −1 (la couleur en dur, dans un fichier mort) ; −2 (jetons détournés : `--chart-*` ×3, `--color-on-accent`) | **22** |
| Jetons disponibles pour ce que les écrans demandent | 10 | −5 (bordure de champ, états du menu, teintes de staffing, ombres, échelles : cinq manques sur dix besoins relevés au §3) | **5** |
| Cohérence visuelle mesurée | 20 | −3 (9 tailles pour 5 documentées) ; −3 (18 espacements sans échelle) ; −1 (rayon littéral) | **13** |
| États des composants | 15 | −9 (bouton sans survol, actif, désactivé, chargement ; champ sans survol, sans erreur hors saisie ; bascule sans survol ; tableaux sans survol sauf la liste) | **6** |
| Responsive (poste prioritaire, dégradé jugé) | 15 | −6 (menu qui rejette le contenu sous la ligne de flottaison) ; −3 (débordement de 224 px de la liste à 390 px) | **6** |
| Les deux thèmes | 10 | −3 (jetons de graphique non thémés, hiérarchie inversée en sombre) | **7** |
| Hygiène de la feuille de styles | 5 | −2 (deux systèmes de message, cinq règles redéfinies) | **3** |
| **Total** | **100** | | **62** |

Lecture : le score est bas parce que le **système de jetons s'arrête aux couleurs et aux formes**, pas parce que les écrans sont laids. Les couleurs et les icônes sont irréprochables ; le reste de la valeur s'est accumulé en littéraux, un bloc par story.

## 10. Ce qui est réussi

- **Zéro couleur en dur dans le code de l'application** : le seul cas est dans un fichier mort. La promesse du thème unique tient.
- **Les neuf icônes viennent toutes de Lucide** via `ux_icon()`, aucune dessinée à la main ; toutes héritent `currentColor`.
- **Un seul cadre** (`_shell.html.twig`) hérité par tous les écrans ; menu, barre, bascule, avatar, fil d'Ariane identiques partout.
- **Une seule police hébergée**, quatre graisses, licence jointe.
- **La couleur n'est jamais le seul signal** : pastilles de statut à forme et mot, trois états de staffing à mot, trait et trame, retard dit en mots.
- **Focus visible global**, lien d'évitement, `aria-sort`, `aria-invalid`, région `aria-live` de la saisie, `prefers-reduced-motion` respecté.
- **Les deux thèmes couvrent tous les composants** livrés ; les textes mesurent de 5,66 à 18,91:1.
- **Les états vides** des quatre écrans sont rédigés et distincts du périmètre vide.
- **Tableaux défilants** (`.table-scroll`) : les tableaux larges du staffing se dégradent par un défilement dans leur carte, pas par une page cassée.
