# Audit UX et ergonomie des quatre écrans du sprint 3

Date : 26/12/2026. Base : `5d86f2c`. Rien n'a été corrigé : ni `templates/`, ni `src/`, ni `assets/`, ni `tests/`, ni `design/`. Les 49 écarts de `ecarts-maquettes.md` (identifiants L, E, S, R, C) ne sont pas répétés ; ils sont cités quand un constat les recoupe. Les constats nouveaux portent l'identifiant **U-nn**.

## 1. Comment l'audit a été fait

**Méthode.** Lecture de `CLAUDE.md`, `personas.md`, `docs/01`, `docs/04` (« Ordre de travail », « Principes », « Chiffres et couleur », « Tableaux »), `docs/02` et `ecarts-maquettes.md`. Puis une pile jetable `fabrique-ux` (port 18042), schéma migré, jeu fictif chargé, comptes de démonstration créés, assets compilés. La pile a été supprimée avec `down -v` ; l'arbre de travail est propre.

**Ce qui a été vu dans un vrai navigateur (Chrome), connecté en directeur** — premier audit à le faire :

- `/projets` (douze projets, tri par dérive, thème clair) ; `/projets/P001` et `/projets/P004` (clair) ; `/projets/L002` (sombre) ;
- `/echeancier` (douze cartes, 5 041 px de haut) et `/echeancier/P004` (sombre) ; `/echeancier/L002` ;
- `/staffing` (treize tableaux, 8 179 px) ; `/staffing/P001` (clair et sombre) ; `/staffing/L002`.

**Saisies réellement faites sur P001** : −3 sur « Recette » (refus) ; conflit de saisie (une saisie concurrente envoyée par l'API, puis la même saisie depuis l'écran resté ouvert sur l'ancienne valeur) ; saisie valide ; saisie sur un lot mal orthographié (« Recete »).

**États produits à la main** : j'ai importé deux lignes de `data/cas-limites/projets.csv` (L002 « Budget absent », L003 « Sans reste à faire ») dans la base jetable, pour voir les chiffres « non calculables » à l'écran.

**Ce que je n'ai pas pu vérifier :**

- **Compte du chef de projet** : non rouvert. Les parcours 1 et 3 sont donc jugés pour le directeur ; le chef est jugé sur `ecarts-maquettes.md` et sur le code (mêmes gabarits, périmètre réduit à ses projets). Raison : les cookies de session sont partagés entre ports de `localhost` ; une autre pile a écrasé ma session, j'ai basculé sur `127.0.0.1` et gardé le directeur.
- **Thème sombre de `/projets`, `/projets/P001`, `/echeancier` (index) et `/staffing` (index)** : non vus ; le sombre n'a été regardé que sur les écrans listés plus haut. Aucun défaut sombre constaté sur ceux-là.
- **Clavier** : non parcouru à la main (lu dans le code par le précédent audit). **Contrastes** : non mesurés. **390 px** : non regardé.
- **Retard critique** (échéancier) : seul un retard « à surveiller » existe dans le jeu.
- **Aucun utilisateur réel n'a été observé** : les personas sont dérivés (avertissement de `personas.md`). Les jugements sont des hypothèses d'expert, pas des mesures de temps ou d'erreurs.
- Le message de saisie concurrente a été produit en deux fenêtres simulées, pas par deux personnes. Le jeu de démonstration n'a pas de « Global » récent pour tester la décision « Hors du total » dans un cas d'usage réel.

## 2. Les dix heuristiques

Notes de 1 (défaillant) à 5 (exemplaire).

| # | Heuristique | Note | Observation, appuyée sur un écran |
| --- | --- | --- | --- |
| 1 | Visibilité de l'état du système | **3** | *Bien* : la liste dit « Triés par dérive décroissante » et la colonne triée est marquée ; la saisie valide recalcule atterrissage et marges sous les yeux (146 → 148 j, 27,9 → 27,5 %). *Mal* : le succès dit « enregistré » sans la valeur, l'avant ni l'après ; le statut de la fiche (« Critique depuis le 18/01 ») est hors de vue quand on saisit, 600 px plus bas. Chaque fiche affiche « Aucun import enregistré : la fraîcheur des données est inconnue » (U-12), alors que le pied de page dit « données au 18/01/2027 ». |
| 2 | Correspondance avec le monde réel | **4** | Le vocabulaire est celui du métier : vendu, consommé, reste à faire, atterrissage, « Facturé d'avance », « Manque 4 j ». Les phrases de statut citent la règle, la valeur et le seuil. Réserve : « Marge vendue » et « Marge à terminaison » ne sont jamais définies sur l'écran sans cliquer « Voir le calcul » (L4). « Ferme / provisoire » est bien expliqué en légende. |
| 3 | Contrôle et liberté | **2** | `/projets/P001` : aucune annulation d'une saisie enregistrée, et l'historique n'a ni « corriger » ni « supprimer ». Une erreur de frappe sur le lot a **modifié le total retenu** (153 → 163 j) avec le même message de succès (U-01). L'écran ne laisse aucune sortie : il faut ressaisir l'ancienne valeur à la main, sans savoir si elle était à 28 ou 30 (U-02). |
| 4 | Cohérence et standards | **3** | Même coque, mêmes pastilles, même formatage des nombres sur les quatre écrans. Incohérences : `/staffing/P001` s'intitule « Staffing prévu · toute l'entité » alors qu'il montre un seul projet (U-06) ; le fil d'Ariane de la fiche part de « Accueil » alors que l'on vient de « Projets » (R11, S1) ; le champ de recherche du cadre quitte la liste (L8) ; le message de succès vert et celui de refus rouge ont la même forme que le conflit. |
| 5 | Prévention des erreurs | **2** | Le lot est un champ texte libre, sans liste fermée (R1) : « Recete » est accepté comme **nouveau lot** (U-01). La valeur −3 n'est pas empêchée à la saisie, seulement refusée à l'envoi. Point positif : l'indication « Ce lot vaut déjà 28 j pour aujourd'hui : votre saisie le remplacera » prévient de l'écrasement. |
| 6 | Reconnaissance plutôt que rappel | **3** | La liste ne dit pas *pourquoi* un projet est orange : TMA catalogue est « À surveiller » avec une dérive de **−0,8 %** et aucune mention d'échéance (U-03). Il faut ouvrir la fiche. Dans la saisie, l'utilisateur doit se rappeler le nom exact des lots : il n'est proposé qu'en suggestion. L'échéancier nomme le retard dans la ligne, pas dans l'alerte (E1). |
| 7 | Flexibilité et efficacité | **2** | Le chef de projet, pour son point hebdomadaire, doit saisir **un lot à la fois** dans un formulaire à deux champs (R1) : quatre lots, quatre saisies, avec `PRJ-03` qui promet « par lot ». Le directeur n'a ni filtre ni recherche utile sur `/echeancier` (5 041 px) ni `/staffing` (8 179 px). Aucun raccourci de la liste vers l'échéancier ou le staffing du projet. |
| 8 | Design minimaliste | **4** | Écrans sobres, une information par bloc, aucun graphique décoratif, pas de texte superflu. Les tableaux denses de la liste et du staffing conviennent à des gestionnaires. Seul bémol : les cartes « Facturé / CA produit / Reste » répétées douze fois sans différenciation. |
| 9 | Récupération après erreur | **3** | Le refus (−3) est compréhensible : « Le reste à faire ne peut pas être négatif : saisissez zéro ou plus », la valeur reste dans le champ, le champ est entouré. Le conflit est **mal récupérable** : « Rechargez la valeur enregistrée, puis saisissez à nouveau » — l'écran n'a pas de bouton ni de lien pour recharger, et une simple nouvelle validation **écrase** la valeur de l'autre (U-02). |
| 10 | Aide et documentation | **3** | Les phrases d'aide sont bonnes : « Facturé d'avance : ce n'est pas une erreur », « Voir le calcul ». Mais « Hors du total : pas de saisie à la dernière date » (R8) n'explique ni ce que c'est ni quoi faire ; l'action demandée d'un chiffre non calculable n'est pas faisable par le chef de projet (U-04). |

**Total : 29 / 50.**

## 3. Les trois parcours

### 3.1 « Mon projet dérive, pourquoi ? »

Départ : `/projets`, directeur, projet Portail adhérents (+12,5 %, critique).

| Étape | Écran | Action | Ce que l'on apprend |
| --- | --- | --- | --- |
| 1 | `/projets` | repérer la ligne rouge (en tête, triée) | *que* ça dérive, de combien |
| 2 | `/projets/P001` (clic sur le nom) | lire le bloc « Statut » | *quel critère* : dérive +12,5 % pour un seuil de 10 % ; écart de marge 8,01 pts pour un seuil de 8 |
| 3 | même page, descendre | lire l'historique par lot | Reprise de données 30 → 34 j, Recette 29 → 28 j ; **le lecteur doit calculer lui-même** |

**Pages traversées : 2. Clics : 1.** La liste est une bonne porte d'entrée : tri par dérive, pastille avec mot, forme et couleur. En revanche le parcours **s'arrête à la description, pas à la cause** :

- aucun écran ne dit *quel lot* ni *quelle équipe* a fait grimper l'atterrissage, ni *depuis quand* ; l'historique par lot est une pile de tableaux, avec six semaines pour « Global » (R9) ;
- la dérive n'est pas comparée à la semaine précédente : la maquette annonce un « avant / après » (R2), le code n'en donne pas ;
- le **consommé n'est pas ventilé par lot** : on voit un reste qui monte, jamais un consommé plus rapide que prévu ;
- le lot « Global » (156 j) est marqué « Hors du total » sans dire pourquoi ni ce que cela change : sur P001, 84 + 28 + 34 = 146 j, le chiffre en carte, et la ligne de 156 j juste dessous laisse croire à une erreur (U-05) ;
- aucun lien de la fiche vers l'échéancier ou le staffing du projet : la seule navigation est le menu latéral, et le menu mène à l'**index** de toute l'entité (U-07).

**Charge cognitive** : moyenne à haute. L'utilisateur doit garder les valeurs de cinq cartes en tête, additionner les lots, et deviner la cause. **Il manque** : une ligne « ce qui a changé depuis le dernier point » et la ventilation de la dérive par lot.

Cas particulier, vu à l'écran : TMA catalogue est « À surveiller » avec **−0,8 %** de dérive, à cause d'un retard de facturation. Depuis la liste, la pastille orange n'est pas explicable sans ouvrir la fiche (U-03) ; depuis la fiche, la raison est écrite mais sans lien vers l'échéance concernée.

### 3.2 « Je mets à jour mon reste à faire »

Départ : `/projets/{id}`, formulaire de la fiche.

1. Descendre jusqu'au formulaire (la saisie est après les six cartes).
2. Taper le nom du lot (texte libre), puis les jours, puis Entrée ou « Enregistrer » : **3 gestes par lot**, un projet à quatre lots = 12 gestes plus quatre rechargements de l'esprit sur le résultat.
3. Lire le recalcul dans les cartes, qui sont **au-dessus du formulaire** : sur un écran de 998 px de haut, les cartes et le formulaire ne sont visibles ensemble qu'après défilement.

**Refus d'une valeur négative (−3), tel qu'affiché :** « Le reste à faire ne peut pas être négatif : saisissez zéro ou plus. » dans un bandeau rouge, champ entouré, valeur conservée. C'est compréhensible sans avoir lu la spécification. Réserves : la zone est un `role="status"` (R6) ; le message arrive **sous** la ligne d'aide « Ce lot vaut déjà 28 j », ce qui pousse l'historique ; l'écran ne dit pas ce qui reste valable (« rien n'a été enregistré »).

**Conflit de saisie, tel qu'affiché :** « Ce lot a déjà été saisi pour aujourd'hui par une autre saisie : rien n'a été écrasé. Rechargez la valeur enregistrée, puis saisissez à nouveau si elle doit changer. »

- « par une autre saisie » ne dit **ni qui ni quelle valeur** (U-02) ; la valeur de l'autre (30 j) n'apparaît que dans la ligne d'aide, mise à jour sans bruit, et dans les cartes qui ont changé sous les yeux de l'utilisateur ;
- « Rechargez la valeur enregistrée » : il n'existe aucune commande de rechargement, la page se met déjà à jour toute seule ;
- le bandeau a **la même apparence** que le refus négatif : rien ne dit qu'on a affaire à un conflit entre deux personnes plutôt qu'à une faute de saisie ;
- surtout, **une seconde validation de la même valeur écrase la valeur de l'autre sans nouvel avertissement** (vérifié : 35 j a remplacé 30 j ; le succès a la forme habituelle). Le message promet « rien n'a été écrasé » puis laisse écraser en un geste. C'est conforme à `PRJ-03` (jamais en silence, puisque l'avis a été donné), mais pour un gestionnaire, l'écran affirme puis laisse faire.

**Saisie valide** : « Reste à faire du lot « Recette » enregistré. L'atterrissage, les marges et le statut sont recalculés. » C'est clair, sans la valeur, sans l'auteur, sans l'ancienne valeur (R5, R2). L'utilisateur voit le nouveau total, pas la différence.

**Faute de frappe sur le lot** : « Recete » à 10 j a été accepté avec le même vert que la saisie normale, et le reste retenu est passé de 153 à 163 j, **le projet dérivant de +14,7 % à +17,8 %** (U-01). Aucun message « nouveau lot créé ». C'est la faille d'ergonomie la plus grave du prototype, parce que c'est la seule écriture et qu'elle fausse l'indicateur central.

**Il manque** : une liste fermée des lots du projet, l'avant/après dans le message, la valeur et l'auteur de la saisie concurrente, un bouton « annuler la dernière saisie » (ou au moins une correction visible dans l'historique).

### 3.3 « Quelle facture est en retard, et sur quel projet ? »

Départ : menu → Échéancier (`/echeancier`).

1. Clic sur « Échéancier » (directeur : 1 clic, 1 page).
2. La page fait **5 041 px** : douze cartes empilées, une par projet, **rien en tête de page qui synthétise** (E6). Aucun filtre « en retard ».
3. Le retard est dans la **quatrième carte** (TMA catalogue) : pastille « À surveiller » + « Échéance non facturée : 8 jours pour un seuil à surveiller de 5 jours. », puis, plus bas, la ligne « Revue trimestrielle 10/01/2027 14 400 € À facturer **8 jours de retard** ».

**Étapes : 1 clic, 1 page, mais un défilement de quatre cartes** (un directeur à douze projets, deux ou trois cartes de plus si l'ordre change), puis une lecture croisée entre l'alerte (sans échéance nommée) et la ligne (avec). Le retard est écrit en mots et couleur dans une petite ligne ambre sous l'état, trop discrète dans le sombre par rapport à l'alerte (E1, U-08).

**Charge cognitive** : élevée pour le directeur (balayer douze cartes pour trouver une phrase), faible pour le chef de projet (peu de cartes). **Il manque** : une synthèse en tête (« 1 échéance en retard : TMA catalogue, 14 400 €, 8 jours »), le lien de l'alerte vers la ligne, et le lien depuis la liste des projets (la pastille orange de TMA catalogue y est aujourd'hui inexplicable, voir 3.1).

## 4. Problèmes classés

Gravité : **bloquant** = empêche de mener la tâche ou fausse un chiffre ; **majeur** = fait perdre du temps ou induit en erreur de façon répétée ; **mineur** = gêne ou finition.

### Bloquants

| # | Écran | Constat | Pourquoi c'est un problème pour ce persona | Remédiation |
| --- | --- | --- | --- | --- |
| U-01 | Saisie du reste à faire (R1) | Le lot est un texte libre. « Recete » a créé un lot fantôme à 10 j, le total est passé de 153 à 163 j et la dérive de +14,7 à +17,8 %, avec le message de succès habituel et sans mention de « nouveau lot ». | Camille (P-001) saisit vite, le lundi, sur quatre projets : une faute de frappe fausse la dérive qu'elle est chargée de rendre juste, et elle ne le voit pas (« frustration 2 : saisir sans voir l'effet »). Le directeur lit ensuite un rouge qui n'existe pas. | Liste fermée des lots du projet ; si un nouveau lot est permis, l'annoncer et demander une confirmation ; rappeler la valeur retenue avant/après dans le succès. |
| U-02 | Saisie, conflit | Le conflit dit « par une autre saisie » sans qui ni quelle valeur, demande de « recharger » sans moyen de le faire, a la même apparence qu'un refus, et une seconde validation écrase la valeur de l'autre. | Dominique (P-002) ajuste « de façon tracée » : si Camille et lui saisissent le même jour, aucun des deux ne sait ce que l'autre a écrit ; l'écrasement est à un geste. | Nommer l'auteur et la valeur, afficher « votre valeur : 35 — valeur actuelle : 30 (Camille Roux) » avec deux boutons, comme le prévoit la maquette (R7). |

### Majeurs

| # | Écran | Constat | Pourquoi c'est un problème pour ce persona | Remédiation |
| --- | --- | --- | --- | --- |
| U-03 | Liste des projets | TMA catalogue : pastille « À surveiller » avec dérive −0,8 %, sans motif. Aucune colonne ne dit pourquoi un statut est orange ou rouge quand la dérive ne le justifie pas. | Dominique « lit d'abord ce qui est rouge » et veut décider sans ouvrir chaque projet (ACC-09). Une pastille inexplicable le force à ouvrir. | Un libellé court du critère déclencheur sous la pastille, ou en `title`/texte lisible (le statut calcule déjà ses motifs). |
| U-04 | Fiche, échéancier, liste (chiffres non calculables) | La phrase de correction est bonne en toutes lettres (« Corriger les jours vendus du projet. ») mais **non actionnable** : pas de lien, pas de champ, et l'import est interdit au chef de projet (403). Pour L002, la dérive est dite « non évaluable. Saisir le reste à faire », alors que les jours vendus manquent aussi ; l'échéancier ne donne que « Saisir le reste à faire » sans dire que le CA produit dépend aussi du vendu. | Camille comprend *quoi* corriger mais ni *où*, ni *qui* : elle ne peut pas corriger les jours vendus. Elle saisit un reste à faire qui ne débloque rien. | Dire qui corrige (« à demander au directeur ») ; faire pointer chaque demande vers l'endroit concerné (ancre vers le formulaire) ; ne proposer que ce qui débloque réellement le chiffre. |
| U-05 | Fiche, historique | Le lot « Global » (156 j, six lignes) marqué « Hors du total : pas de saisie à la dernière date » est **le plus long du tableau** et semble contredire le « 146 j » des cartes. | Camille y voit une erreur de somme et perd confiance dans la concordance des chiffres (frustration 1). | Écrire « Ce lot n'est plus saisi depuis le 04/01 ; ses 156 j ne comptent pas » et le ranger après les lots actifs. |
| U-06 | Staffing d'un projet | `/staffing/P001` s'appelle « Staffing prévu — huit semaines… toute l'entité » alors qu'il ne montre que Portail adhérents ; pas de fil d'Ariane ni de retour (S1, S2). | Camille cherche *son* équipe : le sous-titre contredit la page. Le directeur croit voir la charge de l'entité. | Titre et sous-titre propres à la page projet. |
| U-07 | Navigation entre écrans | Aucune des quatre pages ne mène aux autres du même projet ; le menu pointe toujours vers l'index. La fiche d'un projet ne lie ni son échéancier ni son staffing. | Les trois tâches de ce rapport traversent les écrans ; chaque changement coûte un retour au menu et une recherche dans l'index. | Une barre de liens « Fiche · Échéancier · Staffing » en tête de chaque page projet (déjà dans les maquettes, C3). |
| U-09 | Échéancier et staffing d'entité | Pas de synthèse ni de filtre : 5 041 px (douze cartes) et 8 179 px (treize tableaux) à défiler. La première information utile (un retard) est à la quatrième carte. | Dominique « repère les projets à traiter en moins d'une minute » (PT-05). | Une ligne de synthèse en tête (E6, S9), éventuellement une carte « en retard » avant la liste. |
| U-10 | Saisie | Un lot à la fois (R1) ; la saisie est sous les six cartes, la réaction du recalcul à 600 px au-dessus du champ. | Le point hebdomadaire doit tenir « en moins de 10 minutes » (PT-04) pour quatre projets. | Tableau des lots avec champ prérempli par lot (maquette) ; garder les cartes visibles pendant la saisie. |

### Mineurs

| # | Écran | Constat | Remédiation |
| --- | --- | --- | --- |
| U-08 | Échéancier | « 8 jours de retard » en petit ambre sous l'état ; alerte sans échéance nommée (E1) ; pas de lien alerte → ligne. | Nommer l'échéance dans l'alerte et mettre le retard dans une colonne (E5). |
| U-11 | Liste, projet sans chiffre | Atterrissage « — j » seul pour un projet non calculable, alors que `docs/04` interdit le tiret seul (déjà noté en fin de `docs/04`) ; la même colonne dit « non calculable » pour la dérive. | Écrire « non calculable » dans les deux colonnes. |
| U-12 | Fiche | « Aucun import enregistré : la fraîcheur des données est inconnue » sur chaque fiche d'un jeu de démonstration chargé hors import, alors que le pied de page annonce « données au 18/01/2027 » (C2). Deux messages sur la fraîcheur se contredisent. | Ne montrer qu'un seul message ; distinguer « jeu de démonstration » de « import manquant ». |
| U-13 | Fiche, projet sans chiffre | « Consommé 0 j » pour un projet sans temps saisi (L002) a l'allure d'un vrai zéro ; il est affiché sans mention, à côté de quatre « — ». | Dire « Aucun temps saisi ». |
| U-14 | Staffing, projet sans affectation | Tableau de zéros et de tirets sous la phrase d'état vide (S11), avec « Besoin non couvert — » qui contredit la phrase « le besoin éventuel ci-dessous n'est couvert par personne ». | Ne pas afficher le tableau, comme le prescrit `docs/04`. |
| U-15 | Staffing | « Besoin non couvert » agrégé : le chef ne sait pas quel profil recruter (S5). 45 cases vides non annoncées (S7). | Détail par profil à la demande. |

## 5. Score

**Méthode.** Chaque heuristique est notée de 1 à 5 (section 2) ; le total sur 50 est doublé pour obtenir un score sur 100. Aucun malus ni bonus n'est ajouté : la gravité des problèmes est déjà portée par les notes de contrôle, de prévention et de récupération.

| | |
| --- | --- |
| Somme des notes | 3 + 4 + 2 + 3 + 2 + 3 + 2 + 4 + 3 + 3 = **29 / 50** |
| Score | 29 × 2 = **58 / 100** |

Lecture : les écrans de **lecture** (liste, échéancier, staffing) sont solides et seraient à 70 environ pris seuls. C'est l'**unique écriture** du prototype qui tire le score vers le bas : deux bloquants (U-01, U-02) s'y trouvent. Cette note est un jugement d'expert sur la base de parcours réels ; elle n'est pas une mesure sur des utilisateurs.

## 6. Ce qui est réussi

- Le tri de la liste par dérive décroissante, avec pastilles à mot, forme et couleur : la ligne rouge se trouve en une seconde.
- La phrase de statut cite règle, valeur et seuil (« Dérive : +12,5 % pour un seuil critique de 10 % »).
- Le chiffre non calculable est écrit en toutes lettres avec une demande de correction (fiche, liste, échéancier), sans couleur de statut ; un projet vide n'affiche pas de faux zéro dans l'échéancier (« non calculable »).
- Le recalcul de la saisie, sans rechargement, est instantané.
- Le refus d'une valeur négative est compréhensible, conserve la valeur et pose `aria-invalid`.
- Le « facturé d'avance » est nommé et expliqué comme normal.
- Le staffing distingue ferme, provisoire et absence par un mot, une bordure et une trame, en clair comme en sombre ; l'absence n'a pas de motif (NFR-007).
- Le thème sombre est lisible sur tous les écrans vus.
- La non-divulgation d'un projet d'autrui (même réponse qu'un projet inexistant).

## 7. Hors périmètre, à signaler pour `docs/06-cible.md`

- Annulation ou correction d'une saisie de reste à faire (U-01, U-02).
- Édition des jours vendus depuis l'application (U-04) : aujourd'hui, seul l'import le corrige.
- Synthèse transversale « échéances en retard » et « besoin non couvert » sur le portefeuille (U-09).
