# Audit d'accessibilité WCAG 2.2 AA — les huit écrans du sprint 4

Date : 27/12/2026. Base : `0fb2d1d`. Niveau visé : **WCAG 2.2 AA** (décision du Product Owner du 26/12/2026, `docs/04-design-system.md`, section « Accessibilité »). Un constat qui ne relève que de AAA (7:1, cibles de 44 px, 2.4.13) est **hors périmètre** : il est mentionné en information, jamais compté. Rien n'a été corrigé ni commité ; la sonde Panther jetable (`tests/Panther/A11yProbeTest.php`, sorties dans `var/a11y-probe/`, ignoré par git) **n'a pas pu être supprimée** : le mode automatique a refusé la commande de suppression ; elle doit l'être avant tout commit.

## 1. Comment l'audit a été fait

### Méthode

- **Une sonde Panther jetable**, construite sur le patron de `ChartScreenTest` : Chromium 156 du conteneur, profil propre, `REFERENCE_DATE=2027-01-18` épinglé avant le démarrage du navigateur, jeu fictif rechargé, comptes créés par `UserProvisioner` avec un mot de passe aléatoire (non lu, non reproduit). Aucune pile voisine : un seul navigateur à la fois, mesures lancées l'une après l'autre.
- Fenêtre 1440 × 900, **deux thèmes** (clic réel sur `[data-theme-choice]`, attente de `html[data-theme]`), **trois sessions** : anonyme, chef de projet, directeur.
- Par écran et par thème, mesures faites **dans le navigateur** avec `getComputedStyle` et la formule de luminance WCAG, fond effectif recomposé en remontant les ancêtres :
  - contraste de **chaque nœud de texte visible** (257 nœuds sur la fiche projet, 135 sur le staffing, 86 sur l'accueil du chef…) ; seuil 4,5:1, 3:1 pour le grand texte ;
  - contraste des **éléments non textuels** : bordures de champs, pastilles de statut, pastilles du staffing, séries et légendes des deux graphiques (SVG), état de la page courante et du choix de thème ;
  - **parcours Tab** réel (touche envoyée au navigateur, 10 à 25 arrêts par écran) : élément, nom, position, `:focus-visible`, contour (style, épaisseur, décalage, couleur), contraste du contour contre son fond, recouvrement par un autre élément en 5 points (2.4.11), ordre vertical ;
  - structure : titres, repères, tableaux (`caption`, `th scope`), SVG (`role`, `aria-label`, `aria-hidden`), éléments sans nom, identifiants en double, zones live ;
  - cibles : taille de chaque cible, et test d'espacement de l'exception de 2.5.8 (cercle de 24 px contre les autres cibles) ;
  - reflow : fenêtre redimensionnée à **320 px** de large, `scrollWidth` contre `clientWidth` (ce n'est **pas** un zoom navigateur à 400 %).
- Lu avant de mesurer : `docs/04` (niveau, « Écarts enregistrés »), l'audit du sprint 3, `ChartScreenTest`. Le HTML de chaque écran a été conservé le temps de l'audit et lu.

### Preuve que les deux rôles ont été ouverts

| | Chef de projet | Directeur |
| --- | --- | --- |
| Compte | `U01`, rôle `ChefDeProjet`, collaborateur `C01` | `U02`, rôle `Directeur`, sans collaborateur |
| Établi par | cadre : « Camille Roux · Chef de projet » ; `h1` de l'accueil « 3 alertes sur vos 4 projets » ; 4 projets listés ; **`/imports` et `/couts-profils` répondent « Erreur 403 »** ; menu sans « Imports » ni « Coût journalier par profil » | `h1` de l'accueil « Accueil du directeur » ; **12 projets** listés, totaux 3 220 j et 2 010 400 € ; **`/imports` (« Importer un fichier CSV ») et `/couts-profils` (« Coût journalier par profil ») s'ouvrent** ; menu avec les deux entrées |
| Écrans mesurés | `/accueil`, `/projets`, `/projets/P001`, `/echeancier/P001`, `/staffing/P001`, + les deux 403 | les mêmes + `/imports`, `/couts-profils` |
| Thèmes | clair et sombre | clair et sombre |

Les deux accueils sont bien deux écrans différents (titres, sections et nombre de liens distincts). L'anonyme n'a vu que `/connexion`.

## 2. Score

### Méthode de calcul (celle du sprint 3, inchangée)

- Chaque écran part de **100**. On retire des points **une fois par constat et par écran concerné**.
- **Bloquant −15** (tâche principale impossible pour un groupe d'utilisateurs) · **majeur −6** (critère A ou AA non respecté, mesuré) · **mineur −2** (lacune A/AA sans effet mesuré sur la tâche, ou interprétable). Les constats AAA ne sont pas comptés.
- **Neuf écrans** : connexion, accueil du chef, accueil du directeur, liste, fiche, échéancier, staffing, imports, coûts par profil. Le cadre commun compte sur chaque écran où il apparaît. Moyenne à poids égal.
- **Écarts déjà enregistrés dans `docs/04` : non comptés** (§4). Les constats déjà faits au sprint 3 mais **absents** de ce tableau sont comptés, et marqués « persiste ».
- Ce score mesure l'écart à la norme sur ce qui a été vérifié (§6). Ce n'est pas une garantie d'accessibilité.

| Écran | Majeurs | Mineurs | Score AA |
| --- | --- | --- | --- |
| Connexion | M2 | m1 | **92** |
| Accueil du chef | M2, M3 | m1 | **86** |
| Accueil du directeur | M2, M3 | m1 | **86** |
| Liste des projets | M2, M3, M4 | m1, m3 | **78** |
| Fiche projet | M1, M2, M3 | m1, m5 | **78** |
| Échéancier | M2, M3 | m1, m4 | **84** |
| Staffing | M2, M3 | m1, m4 | **84** |
| Imports | M2, M3 | m1, m2 | **84** |
| Coûts par profil | M2, M3 | m1 | **86** |
| **Global** | **0 bloquant** | | **84 / 100** |

Détail : accueil = 100 − 2×6 − 2 = 86 ; liste = 100 − 3×6 − 2×2 = 78 ; fiche = 100 − 3×6 − 2×2 = 78 ; échéancier, staffing, imports = 100 − 2×6 − 2×2 = 84 ; connexion = 100 − 6 − 2 = 92 ; coûts = 100 − 2×6 − 2 = 86. Somme 758 / 9 = 84,2.

**Si l'écart de `docs/04` sur les bordures de champs était compté** (−6 sur chacun des neuf écrans, tous portent un champ) : **78 / 100**.

**Progression.** Le sprint 3 donnait **77/100 en lecture AA**, sur **quatre** écrans et avec trois piles qui s'écrasaient (le directeur seul était réellement jugé). Les périmètres diffèrent : le +7 n'est **pas** une progression démontrée. Ce qui est établi : les trois majeurs AA du sprint 3 hors bordures (A2 thème et page courante, A3 placeholder, A4 reflow de la liste) **sont tous encore là, aux mêmes valeurs** ; le seul majeur né du nouveau code est M1.

## 3. Constats

### Bloquants

Aucun. Chaque tâche principale reste faisable au clavier, aux deux comptes, dans les deux thèmes : lire l'accueil, ouvrir un projet, lire les deux graphiques (via leur tableau), importer. (La saisie du reste à faire n'a pas été rejouée, §6.)

### Majeurs

| # | Critère | Écran · thème | Constat **mesuré** | Remédiation |
| --- | --- | --- | --- | --- |
| **M1** | 1.4.11 Contraste des éléments non textuels (indicateur de focus) | Fiche projet · **sombre** · les deux rôles. **Nouveau (graphiques du sprint 4).** | Le lien « Voir les données du graphique » (×2) est dessiné sur la carte du graphique, qui **garde son fond blanc** (`#ffffff`, DES-03). Son anneau de focus, celui du thème sombre (`#ff8db3`, 2 px, décalage 2 px), y fait **2,16:1** (seuil 3:1). Partout ailleurs le même anneau fait 8,45:1 (sur fond sombre). Mesuré au focus réel (Tab). | Un anneau propre à la surface claire des graphiques (par exemple la couleur d'accent du thème clair, 6,40:1 sur blanc). |
| **M2** | 1.4.11 (état de composants) et 1.4.1 | **Tous** les écrans connectés pour la page courante (sombre) ; **tous**, connexion comprise, pour le choix du thème · **persiste** (sprint 3, A2) | **Page courante, sombre** : fond de l'entrée `#3a1530` contre le menu **1,29:1** ; texte de l'entrée courante contre celui des autres **1,16:1** ; seule la teinte rose change (`#ff8db3` contre `#b9bdd6`). En clair : fond 17,52:1, conforme. **Choix du thème** : bouton sélectionné contre l'autre, texte **2,81:1** en clair (`#0b0e2a` / `#555a77`), **1,92:1** en sombre (`#eef0fa` / `#a9aecb`) ; fonds **1,09:1** et **1,07:1** ; même graisse (600), pas de bordure (0 px). Interprétation : l'état n'est porté que par une teinte et une luminosité de texte, sous 3:1. | Un signal qui ne dépend pas de la teinte : barre de 3 px sur l'entrée courante, coche ou graisse sur le thème choisi, ≥ 3:1 contre l'état non sélectionné. |
| **M3** | 1.4.3 Contraste du texte (texte indicatif) | **Tous** les écrans connectés (champ de recherche du cadre), hors connexion · **persiste** (sprint 3, A3) | Placeholder « Projet ou client » : **4,38:1 en clair**, **3,69:1 en sombre** (seuil 4,5:1). Le reste du texte réel passe : minimum mesuré **4,53:1** (bouton principal, blanc sur rose) sur la fiche, **5,50:1** clair / **6,36:1** sombre ailleurs. | Colorer `::placeholder` avec le jeton de texte secondaire (6,74:1 en clair). |
| **M4** | 1.4.10 Redistribution du contenu | **Liste des projets** · clair et sombre, chef et directeur · **persiste** (sprint 3, A4) | Fenêtre de 320 px : le document fait **614 px** pour **305 px** utiles (défilement horizontal de la page). Les huit autres écrans : 305 pour 305, aucun débordement. Cause **non réétudiée** ; l'hypothèse du sprint 3 (liens de tri masqués positionnés hors du conteneur défilant) reste à vérifier. | `position: relative` sur le conteneur défilant ; test à 320 px (il n'existe toujours pas). |

### Mineurs

| # | Critère | Écran | Constat **mesuré** | Remédiation |
| --- | --- | --- | --- | --- |
| m1 | 4.1.2 Nom, rôle, valeur · **persiste** (sprint 3, B11) | Tous (9) | Les deux boutons de thème portent `aria-current="true/false"` et ni `aria-pressed` ni rôle radio. Lu dans le DOM, **rendu par un lecteur d'écran non vérifié**. | `aria-pressed` sur un groupe de boutons à bascule. |
| m2 | 3.2.3 Navigation cohérente (interprétable : ordre relatif conservé, entrée retirée) | Imports · directeur | Le menu de `/imports` compte **5 liens** (Accueil, Imports, Projets, Échéancier, Staffing) ; sur les six autres écrans du directeur il en compte **6**, avec « Coût journalier par profil » entre Accueil et Imports. Les deux écrans n'utilisent pas la même coquille. | Une seule coquille pour `/imports`. |
| m3 | 2.4.6 En-têtes et étiquettes | Liste des projets | Le `h1` de `/projets` est « 3 alertes sur vos 4 projets » (chef) ou « 6 alertes sur vos 12 projets » (directeur) : un constat chiffré, qui ne nomme pas l'écran ; chez le chef il est **identique** à celui de `/accueil`. Le `<title>` (« Projets ») et le `h2` (« Mes projets (4) ») le nomment. | Nommer l'écran dans le `h1`. |
| m4 | 2.4.2 Titre de page · **persiste** (sprint 3, B6) | Échéancier, staffing | `<title>` « Échéancier – Pilotage de projets » et « Staffing – Pilotage de projets » ne nomment pas le projet, alors que la route est `/…/P001` ; le `h1` n'est pas le nom du projet non plus. | Le projet dans le `<title>`. |
| m5 | 1.4.1 Utilisation de la couleur | Fiche projet · graphique de staffing | « Ferme » (`#2f6fdb`) et « Provisoire » (`#0f9d8a`) ne se distinguent que par leur teinte : rapport de luminance entre les deux remplissages **1,41:1**, sans motif. Atténué : légende, ordre d'empilement constant, tableau « Voir les données du graphique » qui donne les mêmes valeurs en texte. Les pastilles du staffing, elles, ajoutent trait plein / pointillé / alvéolé **et** le mot. | Un motif sur les barres provisoires, comme sur les pastilles. |

## 4. Écarts déjà enregistrés : persistent, non comptés

| Ligne de `docs/04` « Écarts enregistrés » | Mesure de ce jour |
| --- | --- |
| « Les quatre écrans — les contrastes sans texte ne sont pas testés (bordures de champs, WCAG 1.4.11) » (26/12/2026) | **Persiste.** Bordure de champ contre son fond : **1,25:1** clair (sur le fond du champ) et **1,32:1** (sur la carte) ; **1,32:1** et **1,41:1** en sombre. Champs : e-mail et mot de passe, recherche, lot, reste à faire, nature du fichier, fichier CSV. Seuil 3:1. Le fond du champ n'aide pas : 1,05:1 contre la carte en clair, 1,07:1 en sombre. |
| « Staffing — aucun test d'état vide ni de rôle directeur » (26/12/2026) | Le rôle directeur a été **ouvert** ici sur le staffing (aucun écart par rapport au chef). L'état vide n'a pas été produit. |

**Corrigé depuis le sprint 3 et confirmé par mesure** : la hiérarchie de contraste des pastilles du staffing est la même dans les deux thèmes. Bordure contre la surface de la page : ferme **4,37 à 4,75** (clair) / **7,58 à 8,12** (sombre) ; provisoire **3,11 à 3,38** / **5,55 à 5,95** ; absence **1,46 à 1,58** / **2,36 à 2,53**. Ordre ferme > provisoire > absence partout, ferme et provisoire ≥ 3:1. L'absence (≈ 1,5:1 en clair) est portée par le mot « Absence » : sa bordure n'est pas nécessaire à la compréhension, **non comptée** (jugement).

## 5. Ce qui est conforme (mesuré)

- **Clavier.** Chaque écran se parcourt à Tab sans piège, de 10 à 25 arrêts, lien d'évitement en premier. **Les lignes de `/projets` sont accessibles autrement qu'à la souris** : chaque ligne porte un lien de nom (4 liens pour 4 lignes chez le chef, 12 pour 12 chez le directeur), atteint à Tab. Aucun arrêt recouvert (2.4.11 : 0 point sur 5 recouvert, sur 420 arrêts). Aucun élément hors fenêtre au focus. Ordre : menu, puis barre supérieure, puis contenu ; la barre supérieure (y = 15) vient après le menu (y jusqu'à 330) : motif habituel, cohérent avec le DOM, non compté. Sur `/imports`, le champ fichier avalait la touche envoyée par la sonde : le bouton suivant (« Importer ») a été atteint par un `focus()` de script, **pas à la touche** (limite de la sonde, non du site).
- **Focus visible (2.4.7).** Contour 2 px plein, décalage 2 px sur tous les arrêts. Contraste contre le fond voisin : **3,18:1** (menu sombre en thème clair) à **6,40:1** en clair ; **8,45:1** à **9,06:1** en sombre ; **seule exception : M1**.
- **Structure.** Un `h1` par écran, aucun saut de titre, un seul `main`, `nav` nommé, fil d'Ariane nommé, sections de la fiche et de l'accueil nommées, `lang="fr"`, aucun identifiant en double, aucun élément interactif sans nom. Tous les tableaux : `caption`, `th scope` sur chaque `th` (liste 11/11, fiche 21/21 et 13/13, staffing 23/23), aucun `th` vide.
- **Graphiques.** Les deux SVG : `role="img"` + `aria-label` qui répète le constat chiffré (« L’atterrissage dépasse le vendu depuis décembre. Le consommé atteint 214 jours et l’atterrissage 360 jours pour 320 vendus. ») ; icônes du cadre en `aria-hidden`. Tableau de données associé à chaque graphique. Étiquettes directes dans le SVG (« 360 j à terminaison », « 320 j vendus », « 214 j consommés »). Séries contre le fond blanc de leur carte : consommé **4,75:1**, atterrissage **3,07:1**, vendu (tiret, gris) **6,74:1**, ferme **4,75:1**, provisoire **3,38:1**, besoin **18,91:1** : tout ≥ 3:1, **identiques dans les deux thèmes** (la carte garde son fond clair, DES-03). Texte des axes ≥ 4,5:1 (minimum de page 4,53).
- **Texte, 1.4.3.** Hors placeholder, aucun nœud sous le seuil, les deux thèmes, les deux rôles. Les deux seuls « échecs » rapportés par la sonde (« Provisoire », 12,5 px) sont des chips à fond alvéolé que la sonde ne sait pas mesurer ; recalculés sur la couleur de base : 16,07 à 18,91:1.
- **Couleur jamais seule.** Alertes de l'accueil : pastille avec le mot (« Critique », « À surveiller ») + gravité écrite. Staffing : mot + bordure (plein, pointillé, alvéolé). Chiffres de l'accueil : la valeur est écrite (« +4,5 % », « 31,1 % »). « Manque 4 j » écrit en toutes lettres.
- **Noms.** Les liens d'alerte « Revoir le reste à faire : Portail adhérents » portent le projet dans leur nom (aucun lien ambigu sur les neuf écrans).
- **Cibles, 2.5.8 AA.** Aucune cible sous 24 × 24 px n'a une autre cible dans un rayon de 12 px : **l'exception d'espacement s'applique à toutes**. Cibles sous 24 px de haut : liens des cartes d'accueil 18 à 21 px, fil d'Ariane 16 px (42 × 16 sur la fiche), lien de nom des tableaux 18 px, bouton « Importer » **74 × 21 px**. Test d'espacement approché : 2.5.8 tenu, avec peu de marge sur ces éléments.
- **Nouveautés 2.2.** 2.4.11 : tenu (ci-dessus). **2.5.7 Dragging** : aucun glisser (`draggable`, tri ou glisser-déposer : 0 élément). **3.2.6 Consistent Help** : aucune aide n'est proposée sur aucun écran (aucun lien aide, contact ou support) : sans objet. **3.3.7 Redundant Entry** : aucun écran ne redemande une saisie déjà faite (connexion ; reste à faire ; import), lu sur les écrans. **3.3.8 Accessible Authentication** : champs `autocomplete="username"` et `current-password`, aucun blocage du collage trouvé dans `templates/` ni `assets/`, aucun test de mémoire ou de cognition : tenu (lu dans le code, collage non éprouvé en navigateur).
- **Rôles.** Le chef reçoit « Erreur 403 » (un seul `h1`, cadre cohérent) sur `/imports` et `/couts-profils` ; le directeur ouvre les deux.

## 6. Ce qui n'a pas été vérifié

| Sujet | Raison |
| --- | --- |
| **Lecteur d'écran réel** (VoiceOver, NVDA, JAWS) | Aucun n'est pilotable ici. Les noms, rôles et `aria-label` sont **lus dans le DOM**, pas écoutés. Les annonces de `div.remaining-feedback` (saisie du reste à faire) et la lecture de `aria-current` sur les boutons de thème (m1) sont des hypothèses. |
| **Autres navigateurs** (Firefox, Safari), **tactile**, **appareil réel** | Un seul moteur : Chromium 156, dans le conteneur. |
| **Zoom navigateur 200 % et 400 %** | Non fait. Seule la **largeur de fenêtre de 320 px** a été mesurée (M4) : ce n'est pas équivalent (la hauteur de menu à fort zoom, relevée au sprint 3, n'a pas été réétudiée). |
| **1.4.12 Espacement du texte** | Non rejoué sur les composants neufs (cartes de l'accueil, fiche à quatre cartes, graphiques, pastilles du staffing). |
| **1.4.13, `prefers-reduced-motion`, contraste élevé Windows (`forced-colors`)** | Non rejoués : aucune animation introduite relevée, mais non mesurée ; le rendu en contraste élevé n'est pas vu. |
| **Formulaire du reste à faire** (3.3.1, 3.3.2, 3.3.3, 4.1.3 : erreurs, champ obligatoire, saisie vide, annonce du succès) | Non rejoué : les constats B7, B8 et A5 du sprint 3 ne sont **ni confirmés ni infirmés**. |
| **États vides** (accueil sans alerte, staffing sans affectation, portefeuille vide) et **valeur non calculable** | Non produits : le jeu fictif ne les porte pas, et aucune donnée n'a été modifiée. Seul l'état « rien à faire cette semaine » (accueil du chef) est apparu et se lit bien. |
| **Page d'erreur 400/500** | Non atteinte. Le constat B10 du sprint 3 (page par défaut en anglais) n'a pas été réétudié. |
| **Survol et infobulles des graphiques** | Le design system promet « valeur exacte au survol et au clavier » ; les SVG n'ont **aucun arrêt clavier** (le tableau en fait office). Non compté : l'exigence est interne, pas WCAG. Aucun survol testé. |
| **Session expirée, 2.2.1** | Non attendue. |
| **Outils automatiques tiers** (axe-core, Lighthouse) | Non lancés : toutes les mesures ci-dessus sont celles de ma sonde, dont les formules reprennent celles de `ChartScreenTest`. Un contrôle axe-core reste à ajouter pour recouper. |
| **Contraste sur fond dégradé ou image** | La sonde signale les nœuds posés sur un `background-image` (chips alvéolées du staffing) sans les mesurer : calculés à la main, cf. §5. |
| **Test d'espacement 2.5.8** | Approché (cercle de 24 px contre les rectangles des autres cibles), pas la définition exacte. |

## 7. Information hors périmètre (AAA, non comptée)

- **2.4.13 Focus Appearance (AAA)** : anneau de 2 px plein, tenu sur tout le parcours sauf M1. Le cahier de mission le range parmi les nouveautés ; il est AAA, donc non compté.
- **Cibles de 44 px** : bascule de thème **36 px**, champ de recherche **38 px**, lien d'évitement **41 px**, liens de tableau **18 px**, bouton « Importer » **21 px**, fil d'Ariane **16 px**. Menu 44 px, boutons principaux 44 px.
- **Contraste renforcé 7:1** : non mesuré en tant que critère.

## 8. Les trois relevés du Product Owner, vérifiés

Ce ne sont pas des critères WCAG : rapportés pour mémoire, **non comptés** dans le score, **à enregistrer** dans « Écarts enregistrés » (les trois en sont absents).

1. **Quatrième carte plus haute : confirmé, et la rangée est plus irrégulière que dit.** Hauteurs mesurées des quatre cartes d'indicateur de l'accueil du chef (fenêtre de 1 440 px, y = 501) : **139, 120, 120 et 157 px**. La première (« Dérive », 139) et la quatrième (« Temps saisis », 157) dépassent les deux autres.
2. **« semaine 2 » contre « semaine 3 » : confirmé.** L'en-tête écrit « 18/01/2027 · semaine 3 » ; la carte « Temps saisis, semaine 2 » la contredit sur le même écran.
3. **« Seuil critique : 10 % » puis « Seuil : 5 % » : confirmé.** Sous-lignes de la même règle « Dérive » : « Dérive · Seuil critique : 10 % · dépassé cette semaine » (critique) puis « Dérive · Seuil : 5 % · dépassé cette semaine » (à surveiller). Le mot « critique » qualifie la gravité de la ligne, pas la règle : lecture ambiguë. Les deux nombres ne sont pas vérifiés contre `docs/02`.
