# Écarts entre les quatre écrans livrés et leurs maquettes rétroactives

Date de la comparaison : 26/12/2026 (date de l'environnement). Base : `174269f`. Rien n'a été corrigé : ni `templates/`, ni `src/`, ni `assets/`, ni `design/maquettes/`. C'est au Product Owner de trancher chaque ligne : **corriger**, ou **accepter et dater**.

## 1. Comment la comparaison a été faite

- Lecture de `docs/04-design-system.md`, des quatre stories (US-009, 011, 012, 013), des passages utiles de `docs/01` et `docs/02`, des huit maquettes (clair et sombre), des gabarits Twig, de `assets/styles/app.css` et des contrôleurs.
- Pile jetable `fabrique-ecarts` (port 18031), schéma migré, jeu fictif chargé, comptes de démonstration créés. Écrans ouverts dans un vrai navigateur (Chrome), en clair et en sombre, avec le compte d'une cheffe de projet : `/projets`, `/echeancier/P004`, `/echeancier/P001`, `/echeancier`, `/staffing`, `/staffing/P001`, `/projets/P001`. Une saisie refusée (−3) puis une saisie valide (42,5 sur « Recette ») ont été faites : le recalcul (374,5 j, +17,0 %, 25,0 %) est celui de la maquette.
- Les maquettes ont été lues dans leur HTML. Elles n'ont pas été ouvertes côte à côte dans le navigateur : la comparaison visuelle repose sur le texte, la structure et les valeurs de style lus, pas sur un recouvrement de captures.

**Non vérifié** :
- Compte du directeur : jamais connecté. Les écrans à douze projets, l'ajustement du directeur (maquette de saisie, état 4) et l'accès au staffing de toute l'entité sont jugés sur le code seulement.
- États non produits par le jeu fictif, jugés **sur le gabarit seulement** : projet sans jours vendus (dérive « non calculable »), retard critique, projet sans échéance, projet sans affectation, besoin entièrement couvert, saisie concurrente.
- Navigation au clavier : lue dans le balisage et le CSS (lien d'en-tête de tri, `summary`, focus visible global), pas parcourue à la main.
- Contraste mesuré : non mesuré. Les captures sombres ne montrent pas de défaut visible.
- Largeur 390 px : non regardée (docs/04 ne l'exige que pour le point hebdomadaire).
- La pile tourne en mode debug : la réponse 400 d'un tri inconnu affiche la page d'erreur de développement ; en production ce serait la page générique. Non évalué.

## 2. Écarts par écran

Gravité : **B** bloquant (exigence de `docs/04` ou d'une story non tenue) · **N** notable · **m** mineur. Origine : **code**, **maquette**, **spécification**. « Vérifié » = vu à l'écran ; « gabarit » = lu dans le code seulement.

### 2.1 Liste des projets (`/projets`, US-009)

Remarque d'ensemble : le code cite pour référence le tableau « Mes projets » de `accueil-chef-de-projet.html`, alors que la story US-009 impose `dashboard-projets.html`, dont la maquette rétroactive reprend les colonnes.

| # | Élément | Maquette | Code livré | Gr. | Origine | Doute |
| --- | --- | --- | --- | --- | --- | --- |
| L1 | Ligne cliquable | Toute la ligne ouvre la fiche | Seul le nom est un lien ; la ligne change de fond au survol sans être cliquable (vérifié) | B | code | US-009 et `docs/04` disent « ligne cliquable ». Le lien reste accessible au clavier. |
| L2 | Titre de la carte | « Un projet dépasse son budget de plus de 10 % » (constat) | « Mes projets (4) » | B | code | Le principe de `docs/04` vise « une carte ou un graphique » ; une carte de tableau en relève sans doute, mais ce n'est pas écrit. |
| L3 | Colonnes | 11 : Projet, Chef de projet, Santé, Vendu, Consommé, Reste, Atterrissage, Dérive, 8 semaines, Marge finale, Prochain jalon | 7 : Projet, Santé, Consommé / vendu (fusionnés), Atterrissage, Dérive, Marge vendue, Prochain jalon (vérifié) | N | code | Vendu, Consommé et Reste absents en colonnes séparées. La story ne les liste pas : elle liste santé, dérive, marge, jalon. |
| L4 | Marge | Marge finale en gras, « vendue 35,9 » dessous | Marge vendue seule (35,9 %) | N | spécification | « Marge » (PRJ-01, US-009) ne dit pas laquelle. La marge à terminaison est celle qui décide, la marge vendue ne bouge pas à la saisie. |
| L5 | Colonne « 8 semaines » (mini-courbe) | Une courbe par ligne | Absente | N | maquette | Aucune story ni exigence ne la demande ; `docs/04` liste le composant « Mini-courbe ». Aucune donnée d'historique n'est exposée à l'écran aujourd'hui. |
| L6 | Chef de projet | Colonne, avec le type de contrat dessous | Absente (le type l'est aussi) | N | code | Sans objet pour un chef (ses projets) ; pour le directeur (douze projets, non vu) la colonne manque. |
| L7 | Tri : signal de la colonne triée | Flèche ▼/▲ visible, « (tri décroissant actif) » lu | Soulignement de l'en-tête ; « (tri actif) » lu sans le sens (vérifié) | m | code | `aria-sort` est bien posé : conforme à `docs/04`. Seul le sens manque au texte lu. |
| L8 | Recherche | État « Recherche sans résultat » sur cette page | `?q=` est géré par `/projets`, mais le champ du cadre soumet vers `/accueil` (vérifié : action `/accueil`) | N | code | Depuis la liste, taper dans le champ quitte la liste. Le texte « Aucun projet ne correspond à « x » » apparaît seulement si l'on construit l'adresse à la main. |
| L9 | Textes d'état | Vide : « …apparaîtront ici dès leur import. » ; recherche : « Vérifiez l'orthographe ou cherchez un client. » | Phrases voisines, plus courtes ; la carte garde son titre « Mes projets (0) » | m | code | |
| L10 | Sous-titre | « Camille Roux · 4 projets actifs · le plus dérivant en premier » | « Triés par dérive décroissante. » | m | code | |
| L11 | Unités | Colonnes sans unité (l'en-tête la porte) | « 214 / 320 j », « 360 j » | m | code | |
| L12 | Dérive non calculable, tri | « non calculable » sans couleur, motif dessous, après les calculées | Gabarit conforme (mot, motif, pas de couleur) ; ordre de tri non vu à l'écran | — | — | Gabarit seulement, pas de projet à zéro jour vendu dans le jeu. |
| L13 | Thème sombre | Palette `theme.css` | Pastilles, soulignement et liens lisibles (vérifié) | — | — | Aucun écart vu. |

### 2.2 Échéancier (`/echeancier/{id}`, US-012)

| # | Élément | Maquette | Code livré | Gr. | Origine | Doute |
| --- | --- | --- | --- | --- | --- | --- |
| E1 | Alerte de retard | Bloc : pastille, phrase, seconde ligne « Règle … échéance concernée, montant, date prévue, seuil critique », lien « Voir l'échéance » | Pastille et une seule phrase (« 8 jours pour un seuil à surveiller de 5 jours ») ; ni l'échéance concernée, ni lien (vérifié) | B | code | US-012 : « alerte liée à l'action » et « sa règle, sa valeur et son seuil ». La valeur et le seuil sont là ; l'action (lien vers l'échéance) et l'échéance nommée manquent. |
| E2 | Titre de carte | « Une échéance de 14 400 € attend sa facture depuis 8 jours » | Nom du projet | B | code | Même réserve que L2. |
| E3 | Indicateurs | 4 cartes : Montant du contrat, CA produit (59,7 % d'avancement), Facturé, Reste à facturer | 3 chiffres en liste : Facturé, CA produit, Reste à facturer (vérifié). Pas de montant du contrat, pas de sous-ligne | N | code | |
| E4 | Titre de page | « Échéancier · TMA catalogue » + pastille de santé du projet | « Échéancier », nom du projet seulement dans la carte ; pas de pastille de santé | N | code | La pastille de santé n'est pas dans la story. |
| E5 | Colonne « Retard » | Colonne dédiée : « 8 jours de retard », « Sans objet », « Pas encore due » | Pas de colonne ; la mention n'existe que sous l'état d'une échéance en retard | N | code | « Pas encore due » n'apparaît nulle part. |
| E6 | Index `/echeancier` | Tableau : Projet, Échéances, Facturé, Solde du produit, Retard ; ligne vers le détail | Une carte complète par projet, empilées, chacune avec son tableau (vérifié) | N | code | Maquette annoncée comme « extrait » ; mais le code ne propose aucun résumé. Non vérifié sur douze projets. |
| E7 | Facturé d'avance | Nommé, sans couleur, reste à facturer retiré ; note « Facturé − CA produit » | Nommé, sans couleur, reste retiré (vérifié sur P001) ; note « ce n'est pas une erreur… » | m | code | Conforme sur le fond. |
| E8 | État vide | « Ni tableau ni en-têtes, ni indicateurs » | Gabarit : phrase d'état vide, mais les chiffres Facturé / CA produit / reste sont rendus au-dessus | N | code | Gabarit seulement. |
| E9 | Retard critique | Pastille « Critique », 20 jours / seuil 15 | Gabarit prévoit pastille et texte ; non vu | — | — | Gabarit seulement. |
| E10 | Méta-ligne | « Brévin Distribution · Run / TMA · Camille Roux · échéances au 18/01/2027 » | Client à côté du nom ; ni type, ni chef, ni date d'arrêté | m | code | |
| E11 | Thème sombre | — | Lisible, retard en couleur et en mots (vérifié) | — | — | Aucun écart. |

### 2.3 Staffing (`/staffing/{id}`, US-013)

| # | Élément | Maquette | Code livré | Gr. | Origine | Doute |
| --- | --- | --- | --- | --- | --- | --- |
| S1 | Fil d'Ariane et retour | « Projets › Portail adhérents › Staffing » + lien « Retour à la fiche projet » | Aucun (vérifié : pas de fil d'Ariane) | B | code | `docs/04` : fil d'Ariane « dès qu'un écran est atteint depuis un autre ». |
| S2 | Titre | « Staffing du Portail adhérents » + méta (client, type, chef, du 18/01 (S3) au 08/03 (S10)) | « Staffing prévu » ; période dans le sous-titre ; la page `/staffing/P001` s'appelle comme l'index | N | code | |
| S3 | Indicateurs | 4 cartes : Besoin non couvert (30 j), Besoin (146 j), Affecté (116 j), Absences (35 j) | Aucune | N | code | Le besoin non couvert reste visible en bas de tableau (exigence de la story tenue). |
| S4 | Graphique | Barres ferme / provisoire / besoin, cadre vide pour le non couvert, titre-constat | Aucun | N | spécification | `docs/04` et la story n'imposent pas de graphique ; l'application n'en a encore aucun (DES-03, US-017). La maquette en introduit un. |
| S5 | Besoin non couvert par profil | Bloc « Calcul » (exemple S10) et tableau par profil (Dév. back 30 j, autres couverts par du provisoire) | Besoin non couvert agrégé par semaine seulement | N | spécification | US-013 : question ouverte « par profil ou agrégé ? » non tranchée. `docs/02` calcule par profil. |
| S6 | Besoin nul / couvert | « Pas de besoin » ≠ « Couvert » | « Couvert » ou « — » (tiret seul) | m | code | `docs/04` proscrit le tiret seul pour une valeur non calculable ; ici la valeur est zéro, cas voisin. |
| S7 | Tableau des personnes | Colonne « Affecté » (total par personne), cases vides lues « Aucune affectation », tri par profil, « aujourd'hui » sur S3 | Pas de total par personne ; cases vides sans texte ; tri alphabétique (vérifié) | m | code | Cellule vide sans texte : un lecteur d'écran lit une case vide. |
| S8 | En-tête de semaine | « S3 18/01 » | « S03 18/01 » | m | code | |
| S9 | Index `/staffing` | Tableau : Projet, Client, Ferme, Provisoire, Besoin non couvert | Carte « Total » puis le tableau complet de chaque projet sur une seule page (vérifié) | N | code | Limite reconnue au README (`shortcut:`). |
| S10 | Projet inconnu ou non attribué | « Ce projet n'existe pas ou ne fait pas partie de vos projets » + « Retour à la liste des projets » | Page 404 générique « Cette page est introuvable. Retour à l'accueil » (vérifié, P005 et P999 identiques) | N | code | Non-divulgation correcte ; le texte et le lien de retour diffèrent. |
| S11 | État sans affectation | « Aucun tableau, pas même ses en-têtes » ; le besoin déclaré reste affiché | Gabarit : la phrase est suivie du tableau complet avec en-têtes et pied | B | code | `docs/04`, « État vide ». Gabarit seulement. |
| S12 | Couleur du « Manque » | Texte neutre, hachure/cadre vide dans le graphique | « Manque 4 j » en couleur d'avertissement dès qu'il y a un manque (vérifié) | N | spécification | `docs/02` ne définit aucun seuil de staffing : la couleur n'est rattachée à aucun critère. Le mot « Manque » accompagne la couleur. Couleur de la maquette en tableau non établie. |
| S13 | Ferme / provisoire / absence | Ferme plein, provisoire hachuré pointillé, absence : jours seulement | Bordure pleine, trame + pointillés, absence en italique pointillé, légende (vérifié) | — | — | Conforme : mot, bordure et trame ; aucun motif d'absence (NFR-007). |
| S14 | Thème sombre | — | Lisible, trames visibles (vérifié) | — | — | Aucun écart. |

### 2.4 Saisie du reste à faire (`/projets/{id}`, US-011)

| # | Élément | Maquette | Code livré | Gr. | Origine | Doute |
| --- | --- | --- | --- | --- | --- | --- |
| R1 | Forme de la saisie | Tableau des lots : dernière saisie, valeur enregistrée, champ prérempli, bouton « Enregistrer » par ligne (actif si la valeur change), ligne « Total retenu » | Un seul formulaire : champ **Lot en texte libre** (suggestions) + champ jours + un bouton (vérifié) | B | code | US-011 : « champ nombre par lot ». Le texte libre permet aussi de créer un lot par faute de frappe (« Recete »). |
| R2 | Avant / après | « Avant la saisie : 360 j, +12,5 % » sous atterrissage, marge, avancement | Aucun « avant » ; les chiffres sont simplement remplacés (vérifié) | N | spécification | La story demande de « voir aussitôt l'effet » ; la maquette ajoute la comparaison. |
| R3 | Cartes d'indicateurs | Atterrissage, Marge à terminaison, Facturé, Avancement | Vendu, Consommé, Reste, Atterrissage, Marge vendue, Marge à terminaison ; ni Facturé ni Avancement (vérifié) | N | spécification | Deux maquettes décrivent la même route : `fiche-projet.html` (US-010) et celle-ci. Voir §3. |
| R4 | Contenu de la page | Graphiques, staffing, échéancier, calcul de marge, notes, bouton « Remplir le point hebdomadaire » | Statut avec motifs, données à compléter, cartes, saisie, historique ; rien des sections de la maquette | N | maquette | Ces sections relèvent d'autres stories (fiche, point hebdomadaire) ; la maquette les a recopiées de la fiche. |
| R5 | Message de succès | « Enregistré. Recette : 42,5 j, saisi par Camille Roux le 18/01 … » | « Reste à faire du lot « Recette » enregistré. L'atterrissage, les marges et le statut sont recalculés. » (vérifié) | m | code | Valeur, auteur et date absents du message ; ils sont dans l'historique. |
| R6 | Refus (valeur négative) | `role="alert"`, valeur enregistrée rappelée | Même phrase, `aria-invalid` et `aria-describedby` posés, valeur saisie conservée ; zone en `role="status"` ; rappel « Ce lot vaut déjà 28 j… votre saisie le remplacera » (vérifié) | m | code | La phrase est identique à la maquette. Une erreur annoncée en « status » est moins prioritaire qu'en « alert ». |
| R7 | Saisie concurrente | Message « Conflit de saisie » et deux choix : reprendre ma valeur / garder la valeur actuelle | Message du conflit, la valeur actuelle devient l'attendu ; la personne ressaisit pour écraser sciemment. Pas de deux choix | N | spécification | PRJ-03 : « jamais écrasées en silence » : les deux dispositifs y répondent. Gabarit seulement. |
| R8 | Lot sans saisie à la date retenue | Phrase : « Global, dernière saisie le 04/01 : ses 156 j ne comptent pas dans le total retenu » | Pastille « Hors du total : pas de saisie à la dernière date » dans la légende du tableau (vérifié) | m | code | Signalé, mais sans la valeur ni la date. |
| R9 | Historique | Un lot à la fois (choix segmenté), « remplace 28 j, saisi le même jour » | Tous les lots empilés ; pas d'annotation « remplace » ; dates en jj/mm/aaaa (vérifié) | m | code | |
| R10 | Ajustement du directeur | Auteur « Direction », transition de statut visible | Pastille « Ajustement du directeur » ; pas de transition | m | code | Gabarit seulement. |
| R11 | Fil d'Ariane | Aucun (maquette) | « Accueil › Portail adhérents » | m | spécification | Depuis la liste des projets, on s'attendrait à « Projets ›… » (cf. maquette de staffing). |
| R12 | Titre de la saisie | « La saisie sur la recette ajoute 14,5 jours de reste à faire » | « Saisir le reste à faire » | m | code | Carte de formulaire, pas d'indicateur. |
| R13 | Thème sombre | — | Lisible, messages en vert/rouge accompagnés d'un texte (vérifié) | — | — | Aucun écart. |

### 2.5 Écart du cadre commun, vu sur les quatre écrans

| # | Élément | Maquette | Code livré | Gr. | Origine | Doute |
| --- | --- | --- | --- | --- | --- | --- |
| C1 | Entrée « Imports » | Absente du menu du chef de projet | Présente pour la cheffe de projet ; `/imports` répond 403 (vérifié) | B | code | `docs/04` : une entrée inutilisable est absente, jamais désactivée. |
| C2 | Origine des données | « import du 18/01 à 06:00 » | « données au 18/01/2027 » | m | maquette | `docs/04` : « date de référence du jeu ». Le code suit la spécification. |
| C3 | Menu | Accueil, Projets, Fiche projet, Point hebdomadaire (chef) | Accueil, Imports, Projets, Échéancier, Staffing | m | spécification | Les maquettes ne s'accordent pas entre elles ; voir §3. |
| C4 | Bouton « Se déconnecter » | Absent | Présent dans la barre | m | spécification | `docs/04` ne le prévoit pas ; il faut bien une sortie. |

## 3. Contradictions de la spécification

À signaler, pas à trancher.

1. **Deux maquettes, une route.** `/projets/{id}` est décrite par `fiche-projet.html` (US-010) et par `saisie-reste-a-faire.html` (US-011), avec des cartes différentes (Facturé et Avancement d'un côté, Vendu / Consommé / Reste de l'autre) et un contenu différent. Une seule page est livrée.
2. **US-009 contre le code.** La story impose la conformité à `dashboard-projets.html` ; le code cite `accueil-chef-de-projet.html`. Les deux tableaux n'ont pas les mêmes colonnes.
3. **« Marge » (US-009, PRJ-01).** Ne dit pas si c'est la marge vendue ou à terminaison.
4. **Qui voit l'échéancier ?** US-012 nomme le directeur ; le code l'ouvre aussi à la cheffe de projet ; la maquette de l'accueil du chef n'a pas cette entrée, celle du directeur oui. Même question pour le staffing (US-013 : chef ; maquette dirigeant : entrée « Staffing et ressources »).
5. **Staffing : par profil ou agrégé ?** Question ouverte de US-013, jamais tranchée ; `docs/02` calcule par profil ; code agrégé, maquette par profil.
6. **Graphique de staffing.** La maquette en contient ; `docs/04` (DES-03) dit qu'aucun graphique n'existe encore et reporte son scénario à US-017.
7. **Couleur du besoin non couvert.** `docs/02` ne définit aucun seuil de staffing ; `docs/04` impose qu'une couleur vienne d'un seuil.
8. **Sprint des stories.** US-012 et US-013 portent « sprint-4 » dans leur fiche, livrées au sprint 3.
9. **Fil d'Ariane.** `docs/04` l'exige « dès qu'un écran est atteint depuis un autre » sans dire qui est le parent : la fiche a « Accueil », la maquette de staffing « Projets », celle de l'échéancier « Échéancier ».
10. **Titre-constat.** `docs/04` ne dit pas s'il vaut pour la carte d'un tableau ou d'un formulaire.
11. **Barre de recherche.** `docs/04` : elle « filtre le portefeuille » ; le code la fait soumettre vers l'accueil.
12. **Lien cassé dans la maquette.** Le fil d'Ariane de l'échéancier pointe `echeancier.html`, qui n'existe pas.

## 4. Ce qui est conforme

- Pastilles de santé : mot, forme (losange, triangle, rond) et couleur sur la liste et la fiche, en clair et en sombre.
- Couleur des chiffres : dérive colorée par son seuil (+12,5 % critique, +5,6 % à surveiller) et neutre au-dessous ; −0,5 % non coloré malgré le signe.
- Tri : en-têtes en liens, `aria-sort`, tri dans l'adresse, tri inconnu refusé.
- Échéancier : états en mots, retard en couleur *et* en mots, facturé d'avance nommé sans alerte, reste à facturer retiré, fil d'Ariane identique à la maquette.
- Staffing : trois états (ferme, provisoire, absence) distingués par un mot, une bordure et une trame ; absences en jours sans motif ; périmètre limité aux équipes du chef ; semaines et chiffres égaux à la maquette (Dév. back 30 j manquants sur P001).
- Saisie : la virgule est lue, le refus négatif garde la valeur saisie et dit la même phrase que la maquette, aucune valeur écrite ; recalcul sans rechargement égal à la maquette (374,5 j, +17,0 %, 25,0 %) ; lot hors du total signalé ; ajustement du directeur tracé.
- Non-divulgation : un projet inexistant et un projet d'autrui donnent la même réponse sur l'échéancier, le staffing et la fiche.
- Cadre commun : icônes Lucide, avatar à initiales, bascule de thème, champ de recherche, « Données fictives », thème clair par défaut, cibles de 44 px.
