# Audit d'accessibilité WCAG 2.2 — les quatre écrans du sprint 3

Date : 26/12/2026. Base : `5d86f2c`. Niveau visé : **AAA** (`docs/04-design-system.md` le pose comme non négociable). Rien n'a été corrigé : ni `templates/`, ni `src/`, ni `assets/`, ni `tests/`, ni `design/`. C'est au Product Owner d'arbitrer chaque constat.

**Une contradiction à signaler, pas à trancher.** `docs/04`, section « Accessibilité », écrit « Niveau visé : WCAG 2.2 AA ». Le cadrage de cet audit dit AAA. Les deux scores ci-dessous (§2) permettent de lire le résultat dans l'un ou l'autre niveau.

## 1. Comment l'audit a été fait, et ce qui n'a pas pu l'être

### Méthode

- Pile jetable `fabrique-a11y` (port 18041), schéma migré, jeu fictif chargé, comptes de démonstration créés, bundle d'assets compilé. **Supprimée avec `down -v` avant le rendu** ; la pile `fabrique` n'a pas été touchée.
- Navigateur : Chromium 159 réel, piloté par `puppeteer-core` depuis l'hôte, en thème clair **et** sombre, à 1 440 px, 720 px (zoom 200 %) et 320 px (zoom 400 %).
- Comptes : cheffe de projet (Camille Roux) **et directeur** (le directeur n'avait jamais été utilisé pour une vérification).
- **axe-core 4.14.1** injecté dans la page, avec les étiquettes `wcag2a`, `wcag2aa`, `wcag21a/aa`, `wcag22aa`, `best-practice` et `wcag2aaa` (donc le contraste renforcé 7:1). Lancé sur les quatre écrans, leurs index (`/echeancier`, `/staffing`), les états vides, les deux comptes, les deux thèmes.
- Mesures faites à la main dans le navigateur (calcul de contraste WCAG sur les couleurs calculées) : bordures de champs, états sélectionné/courant, anneau de focus de chaque élément atteint à la tabulation (couleur, épaisseur, contraste, élément masqué ou non), tailles de cibles, texte du placeholder.
- Parcours au clavier (Tab) de chaque écran dans les deux thèmes ; saisie réelle du formulaire (vide, texte, négatif, `1e9`, `99999`, `42,5`, `<b>x</b>`) avec relevé de la zone d'annonce, du focus et de `aria-invalid`.
- Espacement du texte WCAG 1.4.12 : feuille injectée (interligne 1,5, lettres 0,12 em, mots 0,16 em, paragraphes 2 em) sur les quatre écrans et la connexion, relevé des débordements et des coupures, captures regardées.
- Arbre d'accessibilité Chromium (noms, rôles, `aria-sort`, légendes de tableaux, zones `status`) et inventaire des titres, repères, étiquettes, identifiants en double.
- Émulation `forced-colors: active` (mode contraste élevé Windows), captures regardées.
- États produits **en base de la pile jetable** pour les voir sur l'écran réel : projet sans affectation (staffing vide), projet sans échéance, projet sans jours vendus (valeur non calculable), cheffe de projet sans projet (portefeuille vide), recherche sans résultat, tri inconnu, saisie après perte de session.
- Lu avant de mesurer : `tests/Panther/` (les tests d'écran mesurent le texte à **4,5:1**, c'est-à-dire AA ; je n'ai pas refait ces mesures), `docs/04`, `ecarts-maquettes.md` (49 écarts).

### Ce qui n'a pas pu être vérifié

| Sujet | Raison |
| --- | --- |
| **Lecteur d'écran réel** (VoiceOver, NVDA, JAWS) | Aucun n'est pilotable dans cet environnement. Je n'ai lu que l'arbre d'accessibilité de Chromium. Les **annonces** de la zone `role="status"` du composant Live (succès, refus) ne sont donc pas écoutées : je sais qu'elle existe avant l'événement, qu'elle est polie et que son contenu change, pas ce qu'un lecteur en dit. |
| **Lighthouse** | Non lancé. Il n'ajoute pas d'information (il s'appuie sur axe-core, que j'ai exécuté directement) et ne sait pas se connecter. **Aucun score Lighthouse n'est donné.** |
| **Firefox, Safari, navigateurs tactiles** | Un seul moteur (Chromium). En particulier : les conteneurs de tableau défilants reçoivent le focus clavier dans Chromium 159 ; Safari ne le fait pas, non vérifié. |
| **Expiration réelle de la session (20 min)** | Non attendue. Je l'ai simulée en supprimant le cookie de session avant d'enregistrer (constat A5) ; le message d'expiration prévu par `connexion.html.twig` n'a pas pu être provoqué. |
| **3.1.5 (niveau de lecture, AAA)** | Aucun outil mécanique fiable ; jugement seulement, noté en B3. |
| **Mode production** | La pile tourne en `dev`/debug. La page d'erreur de production d'un tri inconnu est approchée par `/_error/400`, pas observée telle quelle. |
| **Échéance en retard critique, saisie concurrente, graphiques** | Non produits par le jeu fictif (aucun graphique n'existe, DES-03 reporté à US-017). Seules l'échéance « à surveiller » et les pastilles rouges de la fiche ont été mesurées. |
| **Taille de police choisie dans le navigateur** | Les tailles sont en `px` (lu dans `app.css`) : le réglage « taille de police » du navigateur n'a donc aucun effet ; non testé comme tel. Le zoom (200 %, 400 %) fonctionne et a été mesuré. |
| **Médias (1.2.x)** | Sans objet : aucun média. |

## 2. Scores

### Méthode de calcul, noir sur blanc

- Chaque écran part de **100**.
- On retire des points **une fois par constat et par écran concerné** (pas par élément : 31 éléments au même contraste comptent une fois).
- **Majeur : −6** (critère A ou AA non respecté, mesuré, ou perte de donnée sans avertissement). **Mineur : −2** (critère AAA seul, ou lacune sans effet mesuré). **Bloquant : −15** (une tâche principale est impossible pour un groupe d'utilisateurs). Aucun bloquant n'a été trouvé.
- Le score est plafonné à 0. Le global est la moyenne des quatre écrans, à poids égal. Le cadre commun (menu, barre supérieure) compte sur chaque écran où il apparaît, c'est-à-dire les quatre.
- Deux lectures : **AAA** (tous les constats, la cible) et **AA** (uniquement les constats portant sur un critère A ou AA).
- Ce score mesure l'écart à la norme sur ce qui a été vérifié (§1). Ce n'est pas une garantie d'accessibilité.

| Écran | Majeurs | Mineurs | **Score AAA** | Score AA |
| --- | --- | --- | --- | --- |
| Liste des projets (US-009) | A1, A2, A3, A4 | B1, B2, B3, B10, B11 | **66 / 100** | 72 / 100 |
| Échéancier (US-012) | A1, A2, A3 | B1, B2, B3, B4, B6, B11 | **70 / 100** | 80 / 100 |
| Staffing (US-013) | A1, A2, A3 | B1, B2, B3, B5, B6, B9, B11 | **68 / 100** | 80 / 100 |
| Saisie du reste à faire (US-011) | A1, A2, A3, A5 | B1, B2, B3, B4, B7, B8, B11 | **62 / 100** | 76 / 100 |
| **Global** | | | **66,5 / 100** | **77 / 100** |

Détail : liste = 100 − 4×6 − 5×2 = 66 ; échéancier = 100 − 3×6 − 6×2 = 70 ; staffing = 100 − 3×6 − 7×2 = 68 ; saisie = 100 − 4×6 − 7×2 = 62. En lecture AA, A5 et les mineurs AAA (B1, B2, B3, B4, B5, B6, B9) sortent du calcul.

## 3. Critères WCAG 2.2 non conformes

### Bloquants

Aucun. Chaque tâche principale (consulter la liste, lire un échéancier, lire un staffing, saisir un reste à faire) reste faisable au clavier, dans les deux thèmes, aux deux comptes.

### Majeurs

| # | Critère | Niv. | Écran | Constat **mesuré** | Remédiation |
| --- | --- | --- | --- | --- | --- |
| A1 | 1.4.11 Contraste des éléments non textuels | AA | Les quatre (champ de recherche du cadre) ; saisie (champs « Lot » et « Reste à faire ») ; connexion | Bordure des champs `--color-border` sur leur fond : **1,25 à 1,32:1 en clair, 1,32 à 1,41:1 en sombre** (seuil 3:1). Le bord d'un champ est ce qui le distingue de la page : il est à peine visible. Bordure d'erreur (`--color-critical`, 2 px) conforme. | Une teinte de bordure dédiée aux champs, ≥ 3:1 sur le fond du champ **et** sur celui de la carte. Les valeurs déjà dans le thème pour les graphiques conviennent : `#8A8FA8` donne 3,19 (clair, sur blanc) et `#6C7296` donne 3,63 (sombre, sur `--color-surface-alt`). |
| A2 | 1.4.11 (état d'un composant) ; 1.4.1 | AA | Les quatre (cadre) | **Choix du thème** : le bouton sélectionné ne se distingue de l'autre que par un fond (1,09 / 1,07:1) et une couleur de texte (**2,81:1 en clair, 1,92:1 en sombre** entre les deux boutons) ; même graisse. **Page courante du menu, en sombre** : fond `--color-accent-soft` sur le menu à **1,29:1**, texte de l'entrée courante contre celui des autres à **1,16:1** : seule la teinte rose change. En clair, le menu est conforme (17,5:1). En contraste élevé Windows (émulé), ni la page courante ni le thème choisi ne se voient. Au survol, l'entrée prend le même style que la page courante. | Un signal qui ne dépend pas de la teinte : trait ou barre de 3 px sur l'entrée courante, coche ou graisse sur le thème choisi, avec ≥ 3:1 contre l'état non sélectionné. Distinguer le survol de la page courante. |
| A3 | 1.4.3 Contraste du texte | AA | Les quatre (cadre) | **Texte indicatif (placeholder) « Projet ou client » : `#757575`, soit 4,38:1 en clair et 3,69:1 en sombre** (seuil 4,5:1). Les quatre tests d'écran ne le voient pas : ils ne mesurent que le texte réel, et axe-core ne contrôle pas les placeholders. | Colorer `::placeholder` avec `--color-text-muted` (6,74:1 en clair, ≥ 7 en sombre). |
| A4 | 1.4.10 Redistribution du contenu | AA | **Liste des projets** | À 320 px (zoom 400 %), **la page défile horizontalement** : largeur de document 639 px pour 320 px de fenêtre. Cause identifiée : les `.sr-only` des liens de tri (`position: absolute`) sont dans `.table-scroll`, qui n'est pas positionné ; leur position (x = 506 et 638 px) dans le tableau défilant élargit le document au lieu d'être rognée. Échéancier, staffing et saisie : aucun débordement de page mesuré. | `position: relative` sur `.table-scroll` (ou sur `th`). À vérifier à nouveau par un test à 320 px, qui n'existe pas. |
| A5 | 2.2.6 Délais d'expiration ; 2.2.5 Nouvelle authentification | AAA | **Saisie** | Session expirée (simulée par suppression du cookie) puis « Enregistrer » : redirection vers `/connexion` **sans message**, la saisie tapée (lot, jours) est perdue, aucun avertissement préalable des 20 minutes. Le focus arrive dans le champ e-mail. | Avertir de la durée d'inactivité (texte dans le formulaire), conserver la saisie en attente (ou la garder dans l'URL de retour), et afficher le message d'expiration que le gabarit de connexion prévoit déjà. Classé majeur pour la perte de donnée silencieuse, bien que le critère soit AAA ; vérification partielle (cf. §1). |

### Mineurs

| # | Critère | Niv. | Écran | Constat **mesuré** | Remédiation |
| --- | --- | --- | --- | --- | --- |
| B1 | 1.4.6 Contraste (amélioré) | AAA | Les quatre | Seuil 7:1. **Clair** : texte secondaire `#555A77` sur blanc **6,74** (en-têtes, indications, « Données fictives », rôle de la personne, absence du staffing) et sur le fond de page **6,19** ; liens `#B32256` sur blanc **6,40** et sur le fond de page **5,88** ; pastille critique `#B3261E` sur `#FCEBE9` **5,66**, à surveiller `#855300` sur `#FDF0D5` **5,75**, sous contrôle `#17683F` sur `#E3F4EA` **5,95** ; chiffres colorés `#855300` **6,49** et `#B3261E` **6,53** ; entrée courante du menu et avatar `#B32256` sur `#FCE9F0` **5,50**. **Les deux thèmes** : intitulé de section du menu `#8B8FA7` sur `#01031B` **6,39** (opacité 0,75) ; bouton principal blanc sur `#D8346E` **4,52** (AA tenu à 0,02 près). **Sombre : tout le reste est ≥ 7:1.** Éléments concernés au compte de la cheffe : 31 (liste), 19 (échéancier), 56 (staffing), 43 (saisie) ; au compte du directeur : 66, 121 et 393 (index). Sur les trames du staffing, calculé à la main (axe ne tranche pas) : texte sur rayure 18,91 / 14,35 (clair), 16,07 / 11,36 (sombre) : conforme. | Foncer `--color-text-muted`, `--color-accent-text`, les trois couleurs de statut du texte et `--color-nav-text`/l'opacité de `.nav-section` en clair ; assombrir `--color-accent` pour le bouton. Les tests Panther existants fixent 4,5:1 : passer leur seuil à 7 si la cible reste AAA. |
| B2 | 2.5.5 Taille de la cible (AAA) ; 2.5.8 (AA, conforme) | AAA | Les quatre | Seuil 44 px. Bascule de thème **36 px** de haut, champ de recherche **38 px**, lien d'évitement **41 px**, liens de nom de projet des tableaux **18 px** (liste) et **21 px** (staffing), fil d'Ariane **16 px**, en-têtes de tri 39 à 84 px de large. **2.5.8 (24 px, AA) est tenu** par l'exception d'espacement. `--target-min` vaut 44 px mais ces éléments ne l'utilisent pas, contrairement à ce que dit `docs/04` (« 44 px »). | Appliquer `--target-min` aux boutons de thème, au champ de recherche et au lien d'évitement ; zone cliquable étendue aux liens de tableau (cf. L1). |
| B3 | 3.1.3 Mots rares, 3.1.4 Abréviations, 3.1.5 Niveau de lecture | AAA | Les quatre | « j » (jours), « CA produit », « TMA », « S03 », « Dév. back », et le vocabulaire de gestion (« atterrissage », « dérive », « marge à terminaison ») sans glossaire ni développement. Le calcul de chaque marge s'ouvre (`Voir le calcul`), ce qui aide ; le reste non. Niveau de lecture : jugement, non mesuré. | Un glossaire lié depuis le menu, ou `<abbr title>` sur les abréviations ; « j » écrit « jours » dans les en-têtes. |
| B4 | 1.4.8 Présentation visuelle (longueur de ligne ≤ 80 caractères) | AAA | Saisie ; échéancier | Paragraphe d'introduction de la saisie : **167 caractères sur 1 101 px** ; indication de l'échéancier : 109 caractères sur 1 101 px. Interligne 1,5 : conforme. | `max-width: 70ch` sur le texte courant de `main`. |
| B5 | 2.4.8 Localisation | AAA | Staffing | Aucun fil d'Ariane sur `/staffing/{id}` ni sur l'index (recoupe S1). Liste et saisie/échéancier : conformes. | Fil d'Ariane comme l'échéancier. |
| B6 | 2.4.2 Titre de page (A, formellement tenu) | A | Échéancier ; staffing | `/echeancier/P004` et `/echeancier` ont le même titre « Échéancier – … » ; idem `/staffing/P001` et `/staffing`. Le `h1` du staffing (« Staffing prévu ») ne nomme pas non plus le projet. | Nommer le projet dans `<title>` et dans le `h1` quand l'écran est celui d'un projet. |
| B7 | 3.3.2 Étiquettes ou instructions | A | Saisie | Aucun champ n'indique qu'il est obligatoire (`required` posé, rien de visible) ; **le format attendu (« 42,5 ») n'apparaît qu'après une erreur** ; l'indication « Ce lot vaut déjà … : votre saisie le remplacera » n'est pas reliée au champ (`aria-describedby`). | Mention « obligatoire » et exemple de format dans le libellé ou l'aide permanente ; relier l'aide au champ. |
| B8 | 3.3.1 Identification des erreurs | A | Saisie | Les deux champs vides : **seule l'erreur du lot est donnée**, celle des jours n'apparaît qu'une fois la première corrigée. Les messages sont en français, en texte, reliés au champ fautif par `aria-invalid` + `aria-describedby`, et le focus reste où il était (pas de saut vers le champ). | Lister toutes les erreurs d'un coup ; envisager de déplacer le focus sur le premier champ fautif. |
| B9 | 1.3.1 Information et relations | A | Staffing | **État sans affectation : la phrase explicative est suivie d'un tableau** (en-tête « Personne », huit semaines, pied de totaux à 0) : 8 cellules « — » lues sans sens pour « besoin non couvert nul ». Cellules de personne vides, sans texte (recoupe S6, S7, S11). Portefeuille vide : la légende Ferme/Provisoire/Absence reste affichée sans tableau à légender. | Pas de tableau sans ligne ; « Aucun besoin » à la place de « — » ; légende masquée en état vide. |
| B10 | 3.3.3 Suggestion après erreur ; langue des messages | AA | Liste | `/projets?tri=inconnu` répond 400 ; la page d'erreur de production (observée via `/_error/400`) est **la page par défaut de Symfony, en anglais** (« Oops! An Error Occurred »), `lang="en"`, sans cadre, sans repère `main`, sans lien de retour. Idem 500. Contredit la règle du projet (messages d'erreur en français). Atteignable seulement par une adresse modifiée à la main. | Gabarit d'erreur générique en français hérité du cadre commun (404 et 403 le sont déjà : `acces/erreur.html.twig`). |
| B11 | 4.1.2 Nom, rôle, valeur | A | Les quatre (cadre) | Les boutons de thème portent `aria-current="true/false"`, qui ne désigne pas un état de bascule ; l'arbre d'accessibilité de Chromium n'expose **aucun état** pour ces boutons. Rendu par un lecteur d'écran non vérifié. | `aria-pressed` sur un groupe de boutons à bascule, ou boutons radio. |

### Observations hors critères

À ne pas compter comme non-conformités, mais à savoir au moment d'arbitrer :

- **Pastilles de santé en contraste élevé Windows (émulé)** : les formes (losange, triangle, rond) disparaissent ; le mot « Critique / À surveiller / Sous contrôle » reste, donc 1.4.1 est tenu. Même disparition du signe de l'entrée courante (cf. A2).
- **Zoom 200 % (720 px)** : le menu et la barre supérieure occupent 453 px, plus que la hauteur de fenêtre (450 px) ; le `h1` n'est pas visible sans défiler. Le lien « Aller au contenu » existe. À 400 %, le contenu commence à 574 px pour 256 px de fenêtre.
- **Conteneurs de tableau défilants du staffing et de l'échéancier** : atteignables au clavier dans Chromium, mais sans rôle ni nom (« groupe vide » pour un lecteur d'écran).
- **Saisie de 99 999 jours acceptée sans contrôle de vraisemblance** (le contrôle d'entrée existe : 3.3.4 tenu). Aucune confirmation ni annulation avant remplacement de la valeur du jour.
- Les routes `/staffing/{id}` n'ont **aucun lien** depuis un autre écran (l'index mène à la fiche projet, pas au staffing du projet) : atteignable par l'adresse seulement.

## 4. Ce qui est conforme

Le Product Owner n'a pas à arbitrer ces points.

- **Contraste du texte, AA** : aucune violation de 1.4.3 relevée par axe-core sur les quatre écrans, les index, les deux thèmes, les deux comptes (le seul manquement AA est le placeholder, A3).
- **Thème sombre** : tout le texte est ≥ 7:1, sauf l'intitulé de section du menu (6,39) et le bouton principal (4,52).
- **Anneau de focus** : 2 px pleins, décalage 2 px, **≥ 3:1 contre le fond voisin partout** (3,18 sur le menu sombre en clair, 5,88 à 6,40 ailleurs ; 7,3 à 9,4 en sombre) ; jamais masqué par un autre élément (2.4.11) ; focus visible au clavier sur chaque élément parcouru (2.4.7, 2.4.13).
- **Clavier** : Tab atteint tout dans un ordre logique, sans piège ; liens de tri, `<summary>` « Voir le calcul », formulaire et bascule de thème s'utilisent à la touche ; lien « Aller au contenu » fonctionnel (2.1.1, 2.1.2, 2.4.1, 2.4.3).
- **Espacement du texte (1.4.12)** : interligne 1,5, lettres 0,12 em, mots 0,16 em, paragraphes 2 em : aucun texte coupé ni superposé sur les cinq pages testées. 1.4.13 : aucun contenu au survol ni attribut `title`.
- **Zoom 200 %** : aucun débordement de page, aucune perte de contenu. **400 %** : conforme sauf la liste (A4).
- **Structure** : `lang="fr"`, un `h1` par page, titres ordonnés, repères (`nav` nommé, `header`, `main`, `search`), aucun `id` en double, tableaux avec légende, `th scope`, en-têtes de ligne, `aria-sort="descending"` sur la colonne triée (2.4.6, 1.3.1).
- **Formulaire de saisie** : chaque champ a une étiquette visible reliée ; `autocomplete="off"` justifié ; la virgule décimale est lue ; **messages d'erreur en français**, en texte, `aria-invalid` + `aria-describedby` ; zone `role="status" aria-live="polite"` présente avant l'événement ; **le focus et l'état ouvert de « Voir le calcul » sont conservés après l'enregistrement** par le composant Live ; la saisie conservée après un refus (3.3.1, 3.3.4, 3.3.7, 4.1.3).
- **Valeur non calculable** : « non calculable » écrit, motif dessous, aucune couleur de statut, valeur muette (`—`) masquée aux lecteurs d'écran mais doublée d'un texte (1.4.1, 1.3.1).
- **Statut jamais porté par la couleur seule** : mot + forme sur les pastilles, mot + bordure + trame sur le staffing (ferme/provisoire/absence), « Perte » écrit, retard écrit en lettres (1.4.1).
- **États vides** de la liste, du staffing (portefeuille vide), de l'échéancier (sans échéance), de la recherche sans résultat : texte clair, aucun axe-core. (Le staffing d'un projet sans affectation est le seul à garder son tableau : B9.)
- **Rôle directeur** : mêmes résultats axe-core que la cheffe ; index à douze projets, formulaire d'ajustement et pastille « Ajustement du directeur » sans écart nouveau.
- **Réduction des animations** : `prefers-reduced-motion` respectée. Aucune lumière clignotante (2.3.1, 2.3.3).
- **Cibles de pointage minimales (2.5.8, AA)** : tenues, y compris pour les liens de 18 px, par l'exception d'espacement.
- **Non-divulgation** : un projet inconnu et un projet d'autrui donnent la même page 404 (sécurité, pas WCAG).

## 5. Recoupements avec `ecarts-maquettes.md`

| Constat de cet audit | Écart(s) déjà listé(s) | Lien |
| --- | --- | --- |
| A1 (bordures de champs 1,25 à 1,41:1) | Ligne « Les contrastes sans texte ne sont pas testés » du tableau des écarts enregistrés de `docs/04` (hors `ecarts-maquettes.md`) ; la maquette mesurait 3,19 / 1,41 | **Mesuré ici sur l'application** : l'écart annoncé est confirmé, aucun test ne le couvre |
| A2 (entrée courante, thème) | C3 (menu), C4 (bouton Se déconnecter) | Même cadre, autre critère : C3 parle du contenu du menu, pas de la page courante |
| A3, B1 (contrastes) | §1 de `ecarts-maquettes.md` : « Contraste mesuré : non mesuré » | **Mesuré ici** |
| A4 (reflow, liste) | L3, L7 | L7 : le signal du tri ; la cause du débordement est le texte masqué de ce même lien |
| A5 (session expirée) | aucun | Nouveau |
| B2 (cibles 44 px) | L1 (ligne cliquable), C4 | L1 : « seul le nom est un lien » ; son lien mesure 18 px de haut |
| B3 (abréviations) | L11 (unités) | Même sujet : « j » écrit dans les cellules |
| B5 (fil d'Ariane du staffing) | **S1** | Confirmé : aucun fil d'Ariane (`/staffing/P001`) |
| B6 (titres) | S2, E4 | S2 : titre du staffing ; E4 : titre de l'échéancier |
| B7, B8 (saisie) | R1, R5, R6 | R6 : refus négatif conforme ; B8 : un seul message à la fois, non listé |
| B9 (staffing vide, cellules) | **S11**, S6, S7 | S11 : tableau gardé en état sans affectation, confirmé sur l'écran |
| B10 (404/400) | S10 | S10 : la 404 générique ; la 400 anglaise est nouvelle |
| Observation « liens `/staffing/{id}` » | S9 | Index du staffing, sans lien vers le détail |
| Recherche : `?q=` | L8 | Le champ soumet vers `/accueil` (constaté : action `http://…/accueil`) |
| Staffing, couleur « Manque » | S12 | Contraste : `#855300` sur blanc 6,49:1 (AA tenu, AAA non) |

Aucun des 49 écarts n'a été répété ; seuls les constats qui recoupent ont été cités.
