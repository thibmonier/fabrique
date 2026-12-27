# Audit UX et ergonomie des neuf écrans du sprint 4

Date : 27/12/2026. Base : `0fb2d1d`. Rien n'a été corrigé : ni `src/`, ni `templates/`, ni `assets/`, ni `docs/`. Rien n'est commité, aucune branche créée. Les écarts de « Écarts enregistrés » (`docs/04`) et les constats de l'audit UX du sprint 3 (**U-nn**) ne sont pas recomptés : ils sont cités quand un constat les recoupe, avec la mention **persiste**. Les constats nouveaux portent l'identifiant **V-nn**.

## 1. Comment l'audit a été fait

### Méthode

- Lu avant de regarder : `CLAUDE.md`, `docs/04` (écran ↔ maquette, « Écarts enregistrés », « Tableaux : état vide et valeur non calculable »), `docs/01` (ACC-01 à ACC-12), l'audit UX du sprint 3, `comparaison-captures.md`, l'audit d'accessibilité du sprint 4 (ses constats M1-M4, m1-m5 et les trois relevés du Product Owner ne sont pas redits), et les maquettes `accueil-chef-de-projet.html` et `accueil-directeur.html`.
- **Une sonde Panther jetable** (`tests/Panther/UxProbeTest.php`, **supprimée après usage** ; sorties dans `var/ux-probe/`, ignoré par git et laissé en place : captures, textes, HTML, JSON), bâtie sur le patron de `ChartScreenTest` : Chromium du conteneur, profil propre, `REFERENCE_DATE=2027-01-18` épinglé avant le navigateur, jeu fictif rechargé, comptes créés par `UserProvisioner` avec un mot de passe aléatoire (non lu, non reproduit). Un seul navigateur à la fois, sondes lancées l'une après l'autre ; aucune autre pile.
- Par écran : capture (1 440 px de large, hauteur de page entière), texte rendu (`innerText`), HTML. Les parcours ont été **joués** : clic sur un lien d'alerte, huit saisies de reste à faire (vide, sans jours, sans lot, négative, texte, virgule décimale, lot mal orthographié, retour à la valeur), recherche du cadre, nombre de Tab jusqu'au formulaire, accueil à 390 px, thème sombre de l'accueil et de la fiche.
- **États produits à la main** (sur la base de test rechargée à chaque scénario, par SQL depuis la sonde) : *zéro alerte* (restes saisis rapprochés du vendu, échéance en retard facturée), *données manquantes* (reste à faire supprimé sur P001, jours vendus nuls sur P002, temps supprimés sur P003), *aucun projet* (les quatre projets de C01 réattribués à C02).

### Preuve que les deux rôles ont été ouverts

| | Chef de projet | Directeur |
| --- | --- | --- |
| Compte | `U01`, rôle `ChefDeProjet`, collaborateur `C01` | `U02`, rôle `Directeur`, sans collaborateur |
| Page d'arrivée | `/accueil`, `<title>` « Accueil du chef de projet », `h1` « 3 alertes sur vos 4 projets », cadre « Camille Roux · Chef de projet » | `/accueil`, `<title>` « Accueil du directeur », `h1` « Accueil du directeur », cadre « Directeur Test · Directeur » |
| Projets visibles | 4 (`/projets` : « Mes projets (4) ») ; `/projets/P005` → **404** | 12 (« Tous les projets (12) »), totaux 3 220 j et 2 010 400 € |
| Menu | Accueil, Projets, Échéancier, Staffing | + « Coût journalier par profil » et « Imports » |
| `/imports`, `/couts-profils` | **403** (« Vous n'avez pas accès à cette page. ») | s'ouvrent (« Importer un fichier CSV », « Coût journalier par profil ») |
| Saisie du reste à faire | faite (huit saisies) | faite (une saisie, Recette 30 j : atterrissage 370 → 372 j) |
| Staffing | « les équipes de mes projets » | « toute l'entité » |

Un anonyme a aussi été joué : mauvais mot de passe, puis lien profond `/projets/P001` sans session.

## 2. Les dix heuristiques

Notes de 1 (défaillant) à 5 (exemplaire).

| # | Heuristique | Note | Observation, appuyée sur un écran |
| --- | --- | --- | --- |
| 1 | Visibilité de l'état du système | **3** | *Bien* : le constat chiffré est le titre (« 3 alertes sur vos 4 projets ») ; chaque alerte cite règle, valeur et seuil ; la saisie recalcule sous les yeux (344 j → 359,5 j). Les alertes tiennent dans la première fenêtre (bas de la région à 483 px, ACC-01). *Mal* : l'en-tête dit « semaine 3 » et la carte « Temps saisis, semaine 2 » (relevé du PO, confirmé) : l'utilisateur doute de la fraîcheur ; le succès d'une saisie dit « enregistré » sans la valeur ni l'avant/après (**persiste**, sprint 3 R5), et les cartes qui changent sont **1 067 px au-dessus** du formulaire ; l'accueil ne dit pas pourquoi « À faire cette semaine » est vide (voir V-03). |
| 2 | Correspondance avec le monde réel | **4** | Vocabulaire de gestionnaire : vendu, consommé, atterrissage, dérive, « facturé d'avance », « Manque 4 j ». Réserves : « Règle non lisible · Seuil : sans objet, une donnée manque » (V-05) est un vocabulaire de système ; « Seuil critique : 10 % » puis « Seuil : 5 % » pour la même règle se lit comme deux règles (relevé du PO) ; « Hors du total » n'est toujours pas expliqué (**persiste**, U-05). |
| 3 | Contrôle et liberté | **2** | Aucune annulation d'une saisie enregistrée (**persiste**, U-01/U-02) : j'ai dû ressaisir « Recette » à 28 j pour revenir en arrière, et le lot fantôme « Recete » est resté dans l'historique pour les deux rôles. Les lots ne se suppriment pas. Points positifs : le fil d'Ariane, « Retour à l'accueil » sur les erreurs, la déconnexion visible. |
| 4 | Cohérence et standards | **3** | Même coque, mêmes pastilles à mot et forme, mêmes nombres sur huit écrans. Écarts : dates en `2027-02-05` sur le tableau de l'accueil (les deux rôles) et sur `/couts-profils`, en `05/02/2027` partout ailleurs (V-09) ; `/imports` n'a **pas** de bouton « Se déconnecter » et ses contrôles sont ceux du navigateur (V-10) ; le tableau de l'accueil s'appelle « Projets (4) », celui de la liste « Mes projets (4) » ; le `h1` de `/projets` chez le chef est celui de `/accueil` (a11y m3). |
| 5 | Prévention des erreurs | **2** | Le lot reste un texte libre (**persiste**, écart R1 de `docs/04`) : « Recete » à 10 j a été accepté avec le message de succès habituel et a fait passer la dérive de +12,3 % à +15,5 %. Les refus de forme sont bons (vide, négatif, texte). Et un doute sérieux sur le champ lot : V-02. |
| 6 | Reconnaissance plutôt que rappel | **3** | L'accueil dit *quoi* et *pourquoi* (projet, constat, règle, seuil, lien). En revanche, le lien « Revoir le reste à faire » arrive sur un formulaire **vide**, sans le lot en cause ni la valeur précédente : il faut se rappeler ce que l'on a saisi, et déchiffrer l'historique (V-01). La liste du directeur ne dit pas pourquoi TMA catalogue est orange (**persiste**, U-03). |
| 7 | Flexibilité et efficacité | **3** | Un clic de l'alerte au formulaire (nouveau, et bon). Mais 15 Tab pour atteindre le formulaire depuis le haut de la fiche, un lot par saisie (**persiste**, R1/U-10), pas de filtre sur `/echeancier` (5 041 px pour le directeur, 1 925 px pour le chef) ni `/staffing` (8 179 px / 3 339 px) (**persiste**, U-09), des cartes d'indicateurs non cliquables. |
| 8 | Design minimaliste | **4** | Écrans sobres, une information par bloc, graphiques directement étiquetés. Réserves : rangée de quatre cartes irrégulière (139, 120, 120, 157 px) qui fait ressembler « Temps saisis » à un avertissement ; deux listes de « choses à faire » côte à côte (V-03). |
| 9 | Récupération après erreur | **3** | Messages en français, précis, valeur conservée (« Saisissez un nombre de jours, par exemple 42,5. »). 403 et 404 propres, avec retour à l'accueil. Mais le 403 ne dit ni pourquoi ni à qui s'adresser, et le 404 d'un projet réattribué est identique à celui d'un projet inexistant (voulu pour la confidentialité) sans piste (V-12). Un chiffre faux saisi ne se récupère pas (heuristique 3). |
| 10 | Aide et documentation | **3** | Bonnes phrases d'aide (« Voir le calcul », « facturé d'avance : ce n'est pas une erreur », l'exemple « 42,5 »). Rien ne dit ce qu'est « Temps saisis » sans attendu, ni quoi faire d'une alerte « non évaluable » (V-04). Deux entrées du directeur sont « Bientôt disponible » sans date. Aucune aide, aucun contact. |

**Total : 30 / 50.**

## 3. Les trois parcours

### 3.1 Le chef de projet découvre qu'un projet dérive et veut agir

Départ : connexion → `/accueil` (Camille Roux).

| Étape | Écran | Action | Ce que l'on apprend |
| --- | --- | --- | --- |
| 1 | `/connexion` → `/accueil` | se connecter | arrivée directe, alertes visibles sans défilement : « Critique · Portail adhérents · 360 j pour 320 vendus, +12,5 % · seuil critique 10 % » |
| 2 | `/accueil` | clic sur « Revoir le reste à faire » | **1 clic** ; la page se charge à `/projets/P001#reste-saisie`, défilée de **1 067 px** |
| 3 | `/projets/P001` | repérer le lot en cause | le formulaire est **vide** ; le focus est sur `body` ; les cartes et les graphiques qui montrent la dérive sont hors de vue ; il faut lire quatre tableaux d'historique, sans ventilation de la dérive par lot (**persiste**, sprint 3 §3.1, non enregistré dans `docs/04`) |
| 4 | même page | taper le lot, puis les jours, Entrée | 3 gestes ; texte libre (V-01 pour la suite) |

**4 étapes, 1 clic et 3 gestes de saisie, 2 pages.** Le raccourci de l'alerte vers le formulaire est une vraie amélioration sur le sprint 3 (où il fallait ouvrir la liste, la fiche, descendre). Mais il mène à l'*action* en abandonnant la *raison* : au moment de saisir, Camille ne voit plus ni le chiffre qui l'alarme, ni le lot qui a monté, et ne voit pas non plus le résultat de sa saisie (les cartes sont plus d'un écran plus haut). Pour l'alerte de facturation, « Voir l'échéancier » mène à `/echeancier/P004` : on y lit la ligne en retard (« Revue trimestrielle 10/01/2027 · 14 400 € · 8 jours de retard »), mais **aucun geste n'y est possible** : ni relance, ni contact, ni marquage. C'est une impasse de lecture (hors périmètre prototype, à signaler à `docs/06-cible.md`).

**Charge cognitive** : moyenne à haute sur la fiche (15 arrêts Tab, quatre cartes, deux graphiques, un formulaire, quatre tableaux). **Il manque** : le lot et la valeur précédente préremplis par l'alerte, la carte « Atterrissage » rappelée près du champ.

### 3.2 Le chef de projet saisit son reste à faire

Départ : `/projets/P001`, formulaire. Saisies jouées (chef) :

| Saisie | Résultat à l'écran |
| --- | --- |
| lot vide, jours vides | « Indiquez le lot concerné. » |
| « Recette », jours vides | « Saisissez un nombre de jours, par exemple 42,5. » ; la valeur du lot est rappelée (« Ce lot vaut déjà 28 j pour aujourd'hui : votre saisie le remplacera. ») |
| « Recette », −3 | « Le reste à faire ne peut pas être négatif : saisissez zéro ou plus. » |
| « Recette », « abc » | « …doit être un nombre de jours, avec au plus deux décimales, par exemple 42,5. » |
| « Recette », « 27,5 » | accepté, atterrissage 344 → 359,5 j |
| « **Recete** », 10 | **accepté**, « Reste à faire du lot « Recete » enregistré », dérive +12,3 % → +15,5 %, un nouveau lot dans l'historique |
| « Recette », 28 | accepté ; le lot fantôme reste |
| lot **effacé à l'écran**, 12 | **enregistré sur « Recette »** (V-02) |

Les **refus** sont bons. Le **succès** reste muet sur la valeur. **Il manque** : la liste fermée des lots (R1, enregistré), l'avant/après, l'annulation.

### 3.3 Le directeur cherche où le portefeuille se tend

Départ : connexion → `/accueil` (directeur).

| Étape | Écran | Action | Ce que l'on apprend |
| --- | --- | --- | --- |
| 1 | `/accueil` | lire | « Accueil du directeur — Tous les projets de l'entité. » puis un tableau de douze lignes (client, type, jours vendus, montant, jalon) : **aucune alerte, aucun statut, aucun chiffre de tension** |
| 2 | `/projets` | clic « Projets » | « 6 alertes sur vos 12 projets » ; tri par dérive : trois critiques, deux à surveiller, **sept lignes calmes, puis la sixième alerte** (TMA catalogue, retard de facturation) tout en bas |
| 3 | `/echeancier` | clic « Échéancier » | « 1 échéance en retard » en titre, mais 5 041 px : la ligne est dans la quatrième carte |
| 4 | `/staffing` | clic « Staffing » | « Il manque 34 j de staffing sur 8 semaines » ; 8 179 px, treize tableaux |

**4 pages, 3 clics après l'accueil**, chacune donnant un titre-constat juste. Le directeur trouve *que* ça se tend, pas *où* en une vue : l'accueil, écran qui devrait répondre (ACC-09, ACC-12), n'en dit rien (V-06). Le tri par dérive range une alerte de facturation après sept projets calmes : l'alerte existe, elle est comptée dans le titre, mais n'est pas là où le titre mène l'œil. Les alertes de staffing et de facturation ne se croisent jamais.

**Charge cognitive** : élevée. Le directeur doit faire lui-même la jonction entre quatre écrans.

## 4. Cohérence des interactions d'un écran à l'autre

| Sujet | Constat |
| --- | --- |
| Même chose, même place | Cadre, menu, bascule de thème, recherche : identiques partout **sauf `/imports`**, qui n'a pas « Se déconnecter » (V-10). |
| Constat en titre | Accueil, liste, échéancier, staffing portent un constat chiffré ; la connexion, les imports et les coûts portent un nom. Cohérent avec `docs/04`, mais un utilisateur ne sait plus quel écran il lit (a11y m3). |
| Même geste, même libellé | « Voir le calcul » (fiche), « Voir les données du graphique » (fiche), « Revoir le reste à faire » (accueil), « Voir l'échéancier » (accueil), « Voir le projet » (accueil, données manquantes) : verbes cohérents. Mais « Santé » (liste) et « Statut » (fiche) nomment la même chose. |
| Dates | `05/02/2027` (liste, fiche, échéancier, staffing) contre `2027-02-05` (tableau de l'accueil, deux rôles ; `/couts-profils`) : V-09. |
| Navigation entre écrans d'un même projet | La fiche ne lie ni son échéancier ni son staffing, et le graphique de staffing de la fiche (« Il manque 30 jours de staffing ») ne mène pas à l'écran de staffing (**persiste**, U-07, non enregistré dans `docs/04`). Seule l'accueil du chef lie l'échéancier d'un projet. |
| Recherche du cadre | Elle filtre le tableau de l'écran courant (`?q=`) : « Valmer » → une ligne ; « zzzz » → « Aucun projet ne correspond à « zzzz ». » Chez le chef, « Talvern » (projet d'autrui) → même message : cohérent avec la non-divulgation. Sur la fiche, le champ du cadre n'a pas de cible évidente (non testé). |
| Aide | Aucune, sur aucun écran. |

## 5. États vides, d'erreur et de donnée manquante

Tous ont été **produits** (§1), pas déduits du code.

| État | Écran · rôle | Observé | Jugement |
| --- | --- | --- | --- |
| Colonne « À faire cette semaine » vide (jeu de données, voulu) | Accueil · chef | « Rien à faire cette semaine : aucun point hebdomadaire en retard sur vos projets. » | Lisible isolément ; **contredit sa voisine** : trois alertes à traiter juste à côté (V-03). |
| Zéro alerte | Accueil · chef | h1 « Aucune alerte sur vos 4 projets » ; « Aucune alerte : vos 4 projets sont sous contrôle au 18/01/2027. » | Bon : le constat reste en titre, la date de contrôle est donnée. ACC-06 demande aussi les prochaines échéances : voir contradiction C-2. |
| Aucun projet | Accueil, liste · chef | h1 « Aucun projet à suivre » ; « Aucun projet ne vous est attribué : il n'y a rien à surveiller pour le moment. » ; liste : texte qui dit quand un projet apparaîtra | Bon. Réserve : « Rien à faire… aucun point hebdomadaire en retard sur vos projets » reste affiché pour un chef sans projet ; le menu garde Échéancier et Staffing. |
| Recherche sans résultat | Accueil · les deux | « Aucun projet ne correspond à « zzzz ». » | Bon, texte distinct du périmètre vide, comme `docs/04` l'exige. |
| Reste à faire absent | Accueil, liste, fiche, échéancier · chef | Alerte « Dérive : non évaluable. Saisir le reste à faire du projet. » ; carte « — / Non calculable : aucun reste à faire saisi. » ; échéancier « CA produit non calculable » | Écrit en toutes lettres avec la demande : bon. |
| Jours vendus absents | Accueil, liste, fiche · chef | « Corriger les jours vendus du projet. » avec le lien « Voir le projet » | **Impasse pour ce rôle** (V-04). |
| Temps absents | Liste · chef | Application terrain : « 0 / 420 j · 150 j · −64,3 % · Sous contrôle » | **Un vert calme issu d'une donnée absente** (V-07). |
| Jours vendus absents | Accueil · **directeur** | Refonte intranet : « Jours vendus **0** », total passé de 3 220 à 3 040 | Contredit `docs/04` (« Jamais « 0 » ») (V-07). |
| Page inexistante ou d'autrui | Tous | 404 « Cette page est introuvable. » + « Retour à l'accueil » | Voulu (non-divulgation), sans piste (V-12). |
| Page interdite | Chef · `/imports`, `/couts-profils` | 403 « Vous n'avez pas accès à cette page. » | Menu sans ces entrées : bon ; le message ne dit pas à qui s'adresser (V-12). |
| Connexion refusée | Anonyme | « Identifiants invalides. » | Bon (générique). |
| Lien profond sans session | Anonyme | `/projets/P001` → `/connexion`, puis `/accueil` | La destination demandée est perdue : à confirmer (je n'ai pas rejoué la connexion après le lien profond). |
| Aucun import | Tous | « Données fictives · aucun import » (cadre) et « Aucun import enregistré : la fraîcheur des données est inconnue » (fiche) | Deux phrases pour la même chose (**persiste**, U-12). |
| Erreur 400/500, session expirée, import en échec | — | **Non atteints** | voir §8 |

## 6. Parité entre les rôles

| Question | Chef de projet | Directeur |
| --- | --- | --- |
| Écran d'accueil | Réponse complète à « qu'est-ce qui dérive ? » (US-023) | Tableau des 12 projets sans statut ; deux entrées « Bientôt disponible » (V-06) |
| Voir les alertes | Oui, accueil | Seulement un compteur en titre de `/projets` |
| Saisir le reste à faire | Oui | Oui (le directeur peut saisir : une saisie jouée) ; l'accueil ne lui propose jamais ce geste |
| Importer, coûts par profil | 403 ; entrées absentes du menu | Oui |
| Message qui demande une action interdite | **Oui** : « Corriger les jours vendus du projet. » mène à une fiche sans champ de jours vendus ; la correction passe par l'import, interdit au chef (V-04, **persiste** U-04) | Le directeur peut importer, mais ne reçoit pas ce message (il n'a pas d'alerte à l'accueil) |
| Projet d'autrui | 404 identique à un projet inexistant | sans objet |
| Libellés | « vos 4 projets » | « **vos** 12 projets » : « vos » est faux pour un directeur qui ne possède aucun projet (V-11) |
| Cadre | Complet | Complet sauf sur `/imports` |

## 7. Constats classés

Gravité : **bloquant** = empêche de mener la tâche ou fausse un chiffre ; **majeur** = fait perdre du temps ou induit en erreur de façon répétée ; **mineur** = gêne ou finition. Chaque ligne indique le parcours (P1, P2, P3 : §3.1, 3.2, 3.3).

### Bloquant (aucun nouveau, un persistant)

| # | Écran · rôle · parcours | Constat | Ce que l'utilisateur ne peut pas faire ou comprend de travers |
| --- | --- | --- | --- |
| **U-01** (**persiste**, sprint 3 ; **écart enregistré** : « Saisie du reste à faire — lot en texte libre… À coder », `docs/04`) | Fiche · chef et directeur · P2 | Revérifié à l'écran : « Recete » à 10 j est accepté, le message de succès est le même, la dérive passe de +12,3 % à +15,5 %, le lot fantôme est visible pour les deux rôles et ne s'efface pas. | Le chef ne voit pas qu'il vient de fausser l'indicateur qu'il est chargé de rendre juste ; le directeur lit ensuite un chiffre faux. Compté ici **pour son effet**, pas comme découverte. |

### Majeurs

| # | Écran · rôle · parcours | Constat | Ce que l'utilisateur ne peut pas faire ou comprend de travers | Remédiation |
| --- | --- | --- | --- | --- |
| **V-01** | Accueil → fiche · chef · P1 | Le lien « Revoir le reste à faire » arrive à `#reste-saisie` avec le formulaire vide, le focus sur `body`, et les cartes/graphiques 1 067 px au-dessus. | Camille agit sans voir ce qui l'alarme et sans voir le résultat de son action ; elle doit retrouver seule quel lot a monté. | Précharger le lot et sa valeur ; faire du lien un point d'entrée qui montre l'atterrissage près du champ ; déplacer le focus sur le champ. |
| **V-02** | Fiche · chef · P2 | **À confirmer à la main.** Deux séquences scriptées (champ lot vidé à l'écran après un refus portant sur « Recette ») ont enregistré la valeur sur « Recette » alors que le champ était affiché vide ; l'atterrissage a changé (344 j). Je n'ai pas établi si c'est un défaut du composant (valeur du lot gardée côté serveur) ou un artefact du pilotage (événement `change` du champ). | Si c'est réel : une saisie écrase **en silence une autre valeur que celle que l'écran montre**. C'est alors un bloquant (faux chiffre). | Reproduire à la main avant tout ; lire le lot du formulaire à l'envoi plutôt que d'un état gardé. |
| **V-03** | Accueil · chef · P1 | « À faire cette semaine : Rien à faire cette semaine » est affiché à côté de **trois alertes qui portent chacune un lien d'action**. L'attendu (ligne vide voulue, `docs/04`) est juste ; son effet est qu'un chef lit « rien à faire » sur un écran qui dit trois fois « à faire ». | Camille peut croire que les alertes sont informatives, ou ne pas comprendre pourquoi deux listes de tâches se contredisent. | Nommer la colonne « Points hebdomadaires à remplir », ou dire « Aucun point hebdomadaire en retard ; les alertes sont à gauche ». |
| **V-04** | Accueil, liste, fiche · **chef** · P1 | « Dérive : non évaluable. **Corriger les jours vendus du projet.** » avec le lien « Voir le projet » : la fiche n'a aucun champ de jours vendus ; la correction passe par l'import, interdit au chef (403). (**persiste**, U-04, non enregistré) | Le message demande une action que le rôle n'a pas le droit de faire, sans dire à qui la demander. | Dire « à demander au directeur » ou lier un contact ; ou donner l'action à qui peut l'exécuter. |
| **V-05** | Accueil · chef · P1 | Pour une donnée manquante, la sous-ligne écrit « **Règle non lisible** · Seuil : sans objet, une donnée manque · **dépassé cette semaine** ». « Dépassé » contredit « sans objet ». | Un seuil « dépassé » qui n'existe pas ; « règle non lisible » est lu comme un bug. Et le badge reste « À surveiller » : une donnée manquante a la même gravité qu'un retard de 8 jours. | Une phrase propre aux données manquantes (« Donnée manquante : … ») sans « dépassé » ni « seuil ». |
| **V-06** | Accueil · **directeur** · P3 | L'accueil du directeur est un tableau de douze lignes sans statut, sans alerte, sans chiffre, et deux entrées « Bientôt disponible ». La maquette valide trois décisions, quatre indicateurs, l'activité à 4 semaines ; ACC-01, ACC-09, ACC-12 le demandent. (US-025 n'est pas du sprint, voir C-3.) | Le directeur n'a pas de réponse à « où ça se tend » à l'ouverture ; il doit enchaîner quatre écrans (§3.3). | Hors sprint : à planifier. Ne pas présenter l'écran actuel comme un accueil abouti. |
| **V-07** | Liste, accueil · chef ; accueil · directeur · P1, P3 | Une donnée absente produit un calme faux ou un zéro : *temps supprimés* → « 0 / 420 j · −64,3 % · Sous contrôle » sans mention ; *jours vendus nuls* → « 0 » à l'accueil du directeur et un total amputé (3 040). | Le chef lit « −64 % » comme une bonne nouvelle ; le directeur lit « 0 j vendus » comme un vrai zéro. | Appliquer partout la règle de `docs/04` (« non calculable », jamais « 0 »). Distinguer « aucun temps saisi » d'un consommé nul. |
| **V-08** | Accueil · chef · P1 | Le tableau « Projets (4) » de l'accueil donne type, jours vendus, montant, jalon, **sans la santé ni la dérive** que la maquette y met (voir C-1). | Le chef revoit sur l'accueil quatre noms qu'il vient de lire en alerte, sans savoir lesquels sont sains. | À arbitrer (C-1). |
| **U-07** (**persiste**) | Fiche, graphiques · chef et directeur · P1, P3 | La fiche ne lie ni échéancier ni staffing ; le graphique « Il manque 30 jours de staffing » ne mène pas à l'écran de staffing. | Le chef lit un manque et ne peut pas savoir sur quelle personne ou quelle semaine sans repasser par le menu et chercher le projet. | Un lien « Voir le staffing » sur la carte du graphique ; une barre de liens du projet. |
| **U-09** (**persiste**) | Échéancier, staffing · directeur · P3 | 5 041 px et 8 179 px, sans filtre ; la ligne utile à la quatrième carte. | Le directeur balaye pour trouver une phrase. | Synthèse en tête, filtre « en retard ». |

### Mineurs

| # | Écran · rôle | Constat | Remédiation |
| --- | --- | --- | --- |
| V-09 | Accueil (tableau « Prochain jalon »), `/couts-profils` · les deux | Dates en `2027-02-05` / `2026-01-01`, ailleurs `05/02/2027`. | Un seul format. |
| V-10 | `/imports` · directeur | Pas de « Se déconnecter » ; sélecteur, champ de fichier et bouton « Importer » aux styles du navigateur (« Choose File / No file chosen » dans la langue du navigateur). Recoupe a11y m2 pour le menu. | Une seule coquille ; contrôles aux jetons du design system. |
| V-11 | Liste · directeur | « 6 alertes sur **vos** 12 projets » : le directeur n'a pas de projets « à lui ». | « Les 12 projets » pour ce rôle. |
| V-12 | Pages 403 et 404 · chef | « Vous n'avez pas accès à cette page. » et « Cette page est introuvable. » : ni raison, ni interlocuteur. | Une ligne : « Réservé au directeur » ; pour le 404 d'un projet réattribué, rien à faire (non-divulgation). |
| V-13 | Accueil · chef | Les quatre cartes d'indicateur ne se laissent pas ouvrir (dérive → liste triée, facturé → échéancier). La 4ᵉ carte, plus haute, attire l'œil sur un chiffre sans attendu (« 38 j », relevé du PO). | Lien de chaque carte vers l'écran qui la détaille. |
| V-14 | Accueil, 390 px · chef | Le tableau « Projets (4) » est coupé après la colonne « Type » sans signe visible de défilement. | Indice de défilement ou colonnes réduites (cf. a11y M4 pour la liste). |
| V-15 | Accueil · chef, zéro alerte | Le texte donne la date de contrôle mais pas « les prochaines échéances » (ACC-06) ; le tableau en dessous porte le prochain jalon. | Voir C-2. |

### Confirmés, déjà enregistrés, non recomptés

| Écart `docs/04` | État mesuré aujourd'hui |
| --- | --- |
| Accueil · « Faire compléter les temps », « 38 / 40 j » non calculables (26/12) | Persiste : « 38 j » + « Les jours attendus ne figurent pas dans les données : aucun manque n'est calculé ». Effet : V-03, V-13. |
| Accueil · « À faire cette semaine » vide sur ce jeu (26/12) | Persiste, voulu. Effet : V-03. |
| Accueil · lien par règle (« Revoir le reste à faire » pour l'orange et le rouge) (26/12) | Persiste, constaté. |
| Accueil · « Commencer » mène à la fiche (26/12) | Sans objet ici : aucun point en retard, bouton non rendu. Non vérifié. |
| Liste · « Atterrissage — j » au lieu de « non calculable » (26/12) | **Persiste** : « — j » pour P001 sans reste à faire, avec « non calculable » dans la colonne voisine. |
| Liste · cinq colonnes (L3-L6, L11) ; fiche · carte de calcul, notes, bouton de point (R3-R4) ; saisie en texte libre (R1) ; échéancier sans montant du contrat (E3) | Persistent (non rejoués un à un). R1 : voir U-01. |

## 8. Ce qui n'a pas été vérifié

| Sujet | Raison |
| --- | --- |
| **Aucun utilisateur réel** | Les jugements sont des hypothèses d'expert, pas des mesures. Les personas sont dérivés. |
| **Aucun test de tâche chronométré** | Étapes, clics et Tab sont comptés, pas mesurés en temps. « Moins de 10 minutes pour quatre projets » (PT-04) n'est ni confirmé ni infirmé. |
| **V-02 (lot effacé, enregistré sur l'ancien)** | Observé deux fois en pilotage scripté seulement, jamais à la main. Cause non établie. |
| Saisie concurrente (deux sessions) | Non rejouée ; les constats U-02 du sprint 3 ne sont ni confirmés ni infirmés. |
| Pastille « Ajustement du directeur » | Une saisie du directeur a été faite ; je n'ai pas lu si l'historique l'affiche. |
| Lien profond après connexion | Seule la redirection vers `/connexion` a été vue ; la destination après connexion n'a pas été rejouée. |
| Retard critique, point hebdomadaire, « Commencer » | Aucun point en retard dans le jeu ; l'état avec boutons de « À faire cette semaine » n'a pas été produit. |
| Page d'erreur 400/500, session expirée, import en échec, import réel | Non atteints ; aucun fichier n'a été importé. |
| Thème sombre | Vu sur l'accueil (chef) et la fiche (chef) seulement ; les autres écrans en clair (voir a11y pour les contrastes). |
| Largeurs | 1 440 px partout ; 390 px sur l'accueil du chef seulement. |
| Navigateur | Un seul moteur (Chromium du conteneur), pas de tactile. |
| États produits par SQL | Fabriqués depuis la sonde sur la base de test ; ils illustrent des états plausibles, pas des états qu'un import réel aurait produits. |
| Graphiques | Lus pour leur place et leurs titres ; leur contraste et leur accessibilité sont dans l'audit a11y. |

## 9. Contradictions entre la spécification, la maquette et le code

Signalées, **non tranchées** (règle 3 de `CLAUDE.md`).

| # | Objet | Spécification | Maquette | Code |
| --- | --- | --- | --- | --- |
| C-1 | Tableau de l'accueil du chef | `docs/04` : région « **Mes projets** » | `accueil-chef-de-projet.html` : « Mes projets · Triés par dérive », colonnes Santé, Consommé/vendu, Atterrissage, Dérive, 8 semaines, jalon | Titre « **Projets (4)** » ; colonnes Type, Jours vendus, Montant, Prochain jalon (date en ISO) ; ligne « Total » |
| C-2 | Page sans alerte | ACC-06 : « Prochaines échéances et date du dernier contrôle » | aucun état sans alerte (écart enregistré) | Date du contrôle seulement ; échéances absentes de la zone |
| C-3 | Accueil du directeur | ACC-01, ACC-09, ACC-12 ; US-025 | `accueil-directeur.html` : décisions, chiffres, activité | Tableau de projets + « Bientôt disponible » ; US-025 absente du sprint 4 |
| C-4 | Liste vide d'un chef sans projet | `docs/04` (aucun projet attribué ≠ aucun résultat) | sans maquette | Conforme à `docs/04` ; le menu garde Échéancier et Staffing |
| C-5 | Colonne « À faire cette semaine » | `docs/03` interdit de développer les actions illustratives | Trois lignes avec boutons | Une phrase d'état vide (écart enregistré 26/12) |
| C-6 | Donnée absente | `docs/04` : « non calculable », jamais « 0 » ni « — » seul | sans objet | « 0 » (jours vendus, accueil du directeur), « — j » seul (atterrissage de la liste) |

## 10. Score

**Méthode** (celle du sprint 3, inchangée). Chaque heuristique est notée de 1 à 5 (§2) ; le total sur 50 est doublé. Aucun bonus ni malus : la gravité des constats est déjà portée par les notes des heuristiques 3, 5, 7 et 9.

| | |
| --- | --- |
| Somme des notes | 3 + 4 + 2 + 3 + 2 + 3 + 3 + 4 + 3 + 3 = **30 / 50** |
| Score | 30 × 2 = **60 / 100** |

**Lecture.** Le sprint 3 donnait 58/100. Le +2 n'est **pas** une progression démontrée : l'audit précédent jugeait quatre écrans depuis le seul compte du directeur, celui-ci neuf écrans avec deux rôles ouverts. Ce qui est établi : (a) l'accueil du chef, refait par ce sprint, est **le meilleur écran du produit** pour un gestionnaire (constat en titre, alertes avec règle, valeur, seuil et lien, états vide et zéro bien écrits) ; (b) la seule écriture du produit n'a **pas** bougé : lot en texte libre, aucune annulation, succès muet ; c'est elle qui tire le score vers le bas ; (c) l'accueil du directeur est resté un placeholder.

## 11. Ce qui est réussi

- Le titre-constat de l'accueil chef et son décompte exact (« 3 alertes sur vos 4 projets ») ; les alertes tiennent dans la première fenêtre.
- Chaque alerte donne gravité (mot et forme), projet, constat, règle, seuil et un lien d'action : le chef sait *pourquoi* sans ouvrir la fiche.
- Les trois états de l'accueil produits (« Aucune alerte… », « Aucun projet à suivre », « Aucun projet ne correspond à… ») sont écrits, distincts et utiles.
- Les erreurs de saisie de forme sont dites en français, avec un exemple, la valeur reste dans le champ.
- Les chiffres non calculables d'un reste à faire absent sont écrits en toutes lettres avec la demande.
- Le 403 du chef est propre, et son menu ne propose pas ce qui lui est interdit ; la non-divulgation d'un projet d'autrui tient (404 identique, recherche sans fuite).
- La recherche du cadre fonctionne dans les deux rôles et dit « aucun résultat » honnêtement.

## 12. Hors périmètre, à signaler pour `docs/06-cible.md`

- Annulation ou correction d'une saisie de reste à faire ; liste fermée des lots (R1/U-01).
- Une action sur l'échéance en retard (relance, marquage « facturée »), aujourd'hui lecture seule.
- Un contact ou une demande en un clic pour les corrections que le chef ne peut pas faire (jours vendus).
- Synthèse transversale de la tension du portefeuille (retard de facturation, manque de staffing) à l'accueil du directeur.
