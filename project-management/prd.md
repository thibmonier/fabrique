# Product Requirements Document — Pilotage de projets

## Informations

| | |
| --- | --- |
| Produit | Pilotage de projets (dépôt `fabrique`) |
| Version | 1.0 |
| Date | 2026-12-24 |
| Track | Enterprise (`/bear-workflow:init --enterprise`, score 16) |
| Statut | À relire |
| Source de vérité | `docs/01` à `docs/06`. **Ce PRD dérive de la spécification, il ne la remplace pas.** En cas d'écart, `docs/` l'emporte. |

### Historique des révisions

| Version | Date | Auteur | Changement |
| --- | --- | --- | --- |
| 1.0 | 2026-12-24 | `/bear-workflow:plan --only=prd` | Première rédaction, dérivée de `docs/01` et de `project-management/analysis/`. |

### Comment lire ce document

Chaque exigence porte un identifiant `FR-xxx` ou `NFR-xxx` **et** la référence
d'origine dans `docs/01-specification-prototype.md` (PRJ, ACC, DAS, INT, API,
IA, IAG, DES). Les user stories citeront le `FR-xxx` ; la référence d'origine
permet de remonter jusqu'à la spécification sans passer par ce document.

Les 41 exigences fonctionnelles de `docs/01` sont reprises **une pour une**.
Aucune exigence n'a été ajoutée : le périmètre du prototype est fermé.

## 1. Résumé

### 1.1 Objet

Montrer à un chef de projet et à son directeur quels projets dérivent, combien
cela coûte et quelle décision est attendue.

### 1.2 Contexte

Prototype destiné à devenir la v0 s'il est concluant. Le périmètre est réduit,
pas la qualité. Les chiffres sont aujourd'hui dispersés entre plusieurs
sources, sans qu'aucune ne fasse foi, et une dérive se découvre souvent trop
tard pour être rattrapée.

### 1.3 Périmètre

Douze projets fictifs, deux profils d'utilisateurs, cinq écrans développés sur
dix maquettés. Imports par fichier CSV, API couvrant toute action d'écran,
synthèse rédigée par l'IA sans aucun chiffre venant du modèle.

## 2. Problème

### 2.1 Situation actuelle

Le suivi repose sur des exports et des points hebdomadaires rédigés à la main.
Les chiffres ne concordent pas d'une source à l'autre. Le reste à faire est
estimé de tête. Un projet qui dérive sans que son chef de projet le signale
reste invisible jusqu'au comité suivant.

### 2.2 Points de douleur

| Qui | Douleur | Exigence qui y répond |
| --- | --- | --- |
| Chef de projet | Le point hebdomadaire prend une matinée et personne ne confirme qu'il est lu. | FR-007, FR-017 |
| Chef de projet | Saisir un reste à faire sans voir son effet sur l'atterrissage ni sur la marge. | FR-003, FR-004 |
| Chef de projet | Alerter sans savoir ce que l'alerte produit. | FR-011, FR-026 |
| Directeur | Découvrir une dérive trop tard. | FR-020, FR-021 |
| Directeur | Lire douze points pour en retenir trois. | FR-019 |
| Directeur | Reconstituer un total d'entité à partir de fichiers séparés. | FR-022, FR-012 |
| Les deux | Un même chiffre diffère selon l'écran. | FR-014, NFR-010 |

### 2.3 Opportunité

Une v0 qui tient ces promesses ouvre les quatre lots décrits dans
`docs/06-cible.md`, à condition que le prototype prépare déjà le remplacement
d'un import par un connecteur, la distinction ferme / provisoire / pondérée, le
gel d'un résultat à une date et l'isolement des données sensibles.

## 3. Objectifs et mesure du succès

### 3.1 Objectifs

1. Rendre le point hebdomadaire rapide au point qu'il soit tenu.
2. Faire ressortir, sans lecture, les projets qui méritent une décision.
3. Garantir qu'un même chiffre est identique partout où il s'affiche.
4. Prouver que la pile technique tient avant d'engager l'outil complet.

### 3.2 Objectifs utilisateurs

| Persona | Objectif |
| --- | --- |
| P-001 Chef de projet | Rendre un point juste en moins de 10 minutes, et obtenir une décision quand il est bloqué. |
| P-002 Directeur | Savoir en moins d'une minute sur quoi il est attendu, décider sur pièces, et importer sans doublon en sachant quelle ligne a échoué. |

### 3.3 Indicateurs

Ces valeurs viennent de `docs/01` et de `docs/05`. **Aucune n'est une
estimation ajoutée ici.**

| Indicateur | Cible | Source |
| --- | --- | --- |
| Durée de saisie du point hebdomadaire, second essai | < 10 minutes | PT-04, PRJ-11 |
| Temps pour désigner les projets à traiter parmi 12 | < 1 minute | PT-05 |
| Projets rouges correctement identifiés | 3 sur 3 | PT-05 |
| Synthèses d'IA conservées avec retouches mineures | ≥ 7 sur 10 | PT-07 |
| Affichage d'un écran | < 2 s pour 95 % des requêtes | `docs/05` |
| Écrans passant par l'API | Tous | PT-06, API-01 |

### 3.4 Critères de réussite

La décision de fin de prototype ne dépend que de **PT-04 et PT-05**
(`docs/01`) :

| Résultat | Condition | Suite |
| --- | --- | --- |
| Poursuivre | PT-04 et PT-05 positifs | Présenter l'outil, puis tester les données réelles avec accord |
| Ajuster | L'un des deux est partiel | Corriger, puis refaire le test |
| Arrêter | L'un des deux reste négatif après correction | Étudier un outil du marché |

> **Réserve portée par l'analyse (risque R-01).** La spécification avertit
> qu'un essai mené par l'auteur seul ne suffit pas à conclure PT-04 et PT-05.
> Tant que ces deux tests n'ont pas été refaits avec de vrais utilisateurs,
> aucun des trois résultats ci-dessus n'est acquis, quelle que soit la qualité
> du code livré.

## 4. Utilisateurs

Détail complet dans `project-management/personas.md`, y compris les
anti-personas et la matrice personas / fonctionnalités.

### 4.1 Personas principaux

| ID | Persona | Rôle | Droits (`docs/01`) |
| --- | --- | --- | --- |
| P-001 | Chef de projet | Saisit, cote, demande | Ses projets seulement ; pas de coût journalier, pas de finances d'entité |
| P-002 | Directeur | Consulte, arbitre, ajuste | Tous les projets, toutes les marges, les coûts, le staffing de l'entité, les finances |

### 4.2 Persona secondaire

| ID | Persona | Périmètre dans le prototype |
| --- | --- | --- |
| — | Administrateur | `docs/01` n'a que deux profils : l'administration se limite aux comptes et aux imports, et revient au directeur. L'accueil administrateur est exclu. |

### 4.3 Parcours

1. **Chef de projet, lundi matin** : connexion → accueil et ses alertes expliquées → fiche du projet en dérive → ajustement du reste à faire par lot → cotation des quatre axes → demande d'arbitrage.
2. **Directeur, revue du lundi** : connexion → accueil, projets critiques présentés comme des décisions → réponse ou renvoi avec échéance → coup d'œil aux chiffres clés de l'entité.
3. **Administrateur, après un export** : import CSV → lecture des erreurs ligne par ligne → correction → réimport sans doublon.

## 5. Exigences fonctionnelles

### 5.1 P0 — indispensables au prototype

Ces 34 exigences conditionnent PT-04, PT-05 et PT-06, c'est-à-dire la décision
de fin de prototype.

#### Projets et calculs

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-001 | Lister les projets avec santé, dérive, marge et prochain jalon | Un chef de projet ne voit que les siens ; tri par dérive par défaut | PRJ-01 |
| FR-002 | Afficher vendu, consommé, reste à faire et atterrissage, en jours | Valeurs égales à `data/resultats_attendus.json` | PRJ-02 |
| FR-003 | Saisir le reste à faire par lot | Chaque valeur est historisée avec auteur et date | PRJ-03 |
| FR-004 | Comparer marge vendue et marge à terminaison | Le détail du calcul s'ouvre depuis le chiffre | PRJ-04 |
| FR-005 | Suivre l'échéancier : à facturer, facturé, encaissé | Une échéance dépassée et non facturée déclenche une alerte | PRJ-05 |
| FR-006 | Afficher le staffing prévu à 8 semaines | Affectations fermes et provisoires distinguées, besoin visible | PRJ-08 |

#### Suivi hebdomadaire

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-007 | Préremplir le point avec les données importées et la semaine précédente | Moins de 10 minutes de saisie | PRJ-11 |
| FR-008 | Coter délais, périmètre et qualité, budget, relation client, avec tendance | Le statut global ne dépasse pas le pire axe sans justification ; un seuil critique franchi impose le rouge, même justifié | PRJ-12 |
| FR-009 | Indiquer la confiance dans le prochain jalon, de 1 à 5 | L'écart avec la semaine précédente est affiché | PRJ-13 |
| FR-010 | Tenir un fil de notes partagé | Note datée, attribuée, classée par type, recherchable | PRJ-16 |
| FR-011 | Demander un arbitrage, une décision ou une intervention | Cause, options et échéance obligatoires ; la demande reste ouverte jusqu'à la réponse | PRJ-17 |

#### Dashboards

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-012 | Dashboard Projets : projets qui dérivent et leur coût | Santé, dérive par projet, marge selon la dérive, liste complète | DAS-02 |
| FR-013 | Filtrer le dashboard par santé, type, chef de projet et site | Totaux, graphiques et liste suivent le filtre | DAS-05 |
| FR-014 | Construire l'accueil à partir des mêmes calculs que les dashboards | Un chiffre affiché à deux endroits est identique | DAS-01 |

#### Accueils

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-015 | Ouvrir l'accueil du profil dès la connexion | Alertes visibles sans défilement à 1 440 px ; moins de 2 secondes | ACC-01 |
| FR-016 | Classer les alertes par gravité, puis par ancienneté | 5 au plus à l'écran, puis un lien vers la liste | ACC-03 |
| FR-017 | Expliquer chaque alerte | Règle, valeur, seuil et lien vers l'action | ACC-04 |
| FR-018 | Afficher une page utile quand rien n'est en alerte | Prochaines échéances et date du dernier contrôle | ACC-06 |
| FR-019 | Présenter au directeur chaque projet critique comme une décision à prendre | Chiffres, cause, options et échéance visibles sans ouvrir le projet ; un projet sous contrôle n'est pas détaillé | ACC-09 |
| FR-020 | Passer un projet en rouge dès qu'un seuil critique est franchi, même sans action du chef de projet | Statut recalculé à chaque import ou saisie ; mention « Aucune analyse du chef de projet » ; aucune saisie ne masque ce rouge | ACC-10 |
| FR-021 | Montrer l'activité des 4 semaines suivantes | Par semaine : ferme, provisoire, congés, sans mission, taux d'intercontrat ; aucun motif d'absence | ACC-11 |
| FR-022 | Afficher les chiffres clés de l'entité | Intercontrat, congés, besoins non couverts, CA produit, marge, carnet, facturation ; cible à côté quand elle existe | ACC-12 |

#### Imports

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-023 | Relier les identifiants entre sources | Table de correspondance ; tout élément non relié est signalé | INT-01 |
| FR-024 | Indiquer la fraîcheur des données | Date du dernier import visible sur chaque écran | INT-02 |
| FR-025 | Rejouer un import sans créer de doublon | Deux imports identiques donnent le même résultat | INT-04 |
| FR-026 | Importer par fichier CSV | Formats de `docs/03-donnees.md` ; erreurs listées ligne par ligne | INT-05 |

#### API

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-027 | Rendre par l'API toute action possible à l'écran | Un test échoue si une action n'a pas d'opération | API-01 |
| FR-028 | Partager règles et droits entre interface et API | Tests de droits exécutés sur les deux accès | API-02 |
| FR-029 | Documenter l'API | Contrat OpenAPI à jour à chaque livraison | API-03 |

#### Interface

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-030 | Ouvrir en thème clair par défaut | Le réglage du système ne force pas le sombre | DES-01 |
| FR-031 | Choisir le thème | Choix conservé d'une session à l'autre | DES-02 |
| FR-032 | Afficher les graphiques en clair par défaut, même en thème sombre | Une option séparée les passe en sombre | DES-03 |
| FR-033 | Définir une palette de graphiques par thème | Contraste d'au moins 3:1 avec le fond | DES-04 |
| FR-034 | Exporter et imprimer en clair | Même rendu quel que soit le thème | DES-05 |

### 5.2 P1 — aide par l'IA

Séparable du P0 : IAG-06 exige que l'application reste utilisable avec l'IA
désactivée, et que la recette soit complète dans cet état. Ce lot conditionne
PT-07, qui n'entre pas dans la décision de fin de prototype.

| ID | Exigence | Critère d'acceptation | Source |
| --- | --- | --- | --- |
| FR-035 | Proposer une synthèse du point hebdomadaire | Le chef de projet corrige et valide ; rien n'est publié sans lui | IA-01 |
| FR-036 | N'afficher aucun chiffre venant du modèle | Valeurs insérées par l'application et testées | IAG-01 |
| FR-037 | Montrer les sources et signaler le texte proposé par l'IA | Mention visible au-dessus du texte | IAG-02 |
| FR-038 | Remplacer les noms de personnes et de clients par des codes avant l'envoi | Test automatique sur chaque requête, notes comprises | IAG-04 |
| FR-039 | Journaliser chaque appel avec son coût | Plafond mensuel ; au-delà, l'IA s'arrête, pas l'application | IAG-05 |
| FR-040 | Pouvoir couper l'IA | Recette complète avec l'IA désactivée | IAG-06 |
| FR-041 | Pouvoir changer de fournisseur | Un seul point d'accès aux modèles dans le code | IAG-08 |

### 5.3 P2 — aucune

**Il n'y a pas d'exigence P2.** `docs/06-cible.md` décrit ce que l'outil
complet ajoutera, et précise que rien de son contenu n'est à développer dans
le prototype. Inscrire ces éléments ici, même en P2, contreviendrait à la
règle « rien hors périmètre ». Ils restent dans `docs/06`.

## 6. Exigences non fonctionnelles

### 6.1 Performance et volume

| ID | Exigence | Cible | Source |
| --- | --- | --- | --- |
| NFR-001 | Temps d'affichage d'un écran | < 2 s pour 95 % des requêtes | `docs/05` |
| NFR-002 | Volume de référence tenu | 50 personnes, 100 projets, 5 ans d'historique | `docs/05` |
| NFR-003 | Durée d'exécution des tests de règles de calcul | Quelques millisecondes : PHP pur, sans base ni framework | `docs/05` |

> Le gabarit bear-craft propose par défaut « API < 200 ms », « 1000+
> utilisateurs simultanés » et « disponibilité 99,9 % ». **Ces valeurs ont été
> écartées** : elles ne figurent nulle part dans la spécification, et la
> règle 6 interdit d'introduire un chiffre qui ne vient pas du projet.

### 6.2 Droits et protection des données

| ID | Exigence | Critère | Source |
| --- | --- | --- | --- |
| NFR-004 | Droits vérifiés côté serveur, à l'identique pour l'écran, l'API, les exports et les totaux | Tests de droits sur les deux accès | `CLAUDE.md`, API-02 |
| NFR-005 | Tout ce qui n'est pas explicitement autorisé est refusé | Test par défaut en refus | `docs/01` |
| NFR-006 | Un total qui permettrait de déduire le coût d'une seule personne est masqué | Couvert par un test de droits, pas par une règle d'affichage | `docs/01` |
| NFR-007 | Aucun motif d'absence n'est affiché | Vue d'activité contrôlée | ACC-11 |
| NFR-008 | Comptes locaux avec mot de passe, limitation des tentatives | Hachage par le composant Security | `docs/01`, `docs/05` |
| NFR-009 | Secrets hors du dépôt, analyse des dépendances à chaque livraison | Aucun secret commité | `docs/05` |

### 6.3 Justesse des calculs

| ID | Exigence | Critère | Source |
| --- | --- | --- | --- |
| NFR-010 | Une règle de calcul existe à un seul endroit ; écrans, API et exports l'appellent | Un chiffre affiché à deux endroits est identique | `CLAUDE.md`, DAS-01 |
| NFR-011 | Les seuils sont des paramètres, pas des constantes dans le code | Modifiables sans recompiler ni redéployer | `docs/02` |
| NFR-012 | Les tests des règles de calcul sont écrits avant le code | Référence : `data/resultats_attendus.json` | `CLAUDE.md` |
| NFR-013 | Les cas limites de `docs/02` sont couverts | Fichiers de `data/cas-limites/` | `docs/02` |
| NFR-014 | Aucun chiffre ne vient d'un modèle d'IA | L'application calcule, l'IA rédige | `CLAUDE.md`, IAG-01 |

### 6.4 Accessibilité et interface

| ID | Exigence | Critère | Source |
| --- | --- | --- | --- |
| NFR-015 | Chaque écran est utilisable au clavier | Définition de terminé | `CLAUDE.md` |
| NFR-016 | Contraste des graphiques d'au moins 3:1 avec le fond | Palette définie par thème | DES-04 |
| NFR-017 | Chaque écran est conforme à sa maquette, en thème clair et sombre | Comparaison écran / maquette | `CLAUDE.md` |
| NFR-018 | Cas vides, en erreur et données manquantes traités | Définition de terminé | `CLAUDE.md` |

### 6.5 Qualité et livraison

| ID | Exigence | Critère | Source |
| --- | --- | --- | --- |
| NFR-019 | PHPStan au niveau maximal, sans liste d'erreurs tolérées | Le code est neuf | `docs/05` |
| NFR-020 | Style PER-CS 3.0 | Contrôle automatisé | `docs/05` |
| NFR-021 | Couverture : 90 % des branches sur le code de calcul, 90 % des lignes ailleurs | Branches par Xdebug (`pathCoverage`), lignes par PCOV, **collectées hors de FrankenPHP par le SAPI CLI** | `docs/05` |
| NFR-022 | Contrôle des dépendances entre modules | Un module n'écrit jamais dans les tables d'un autre | `docs/05` |
| NFR-023 | Contrat OpenAPI généré et vérifié en intégration continue | À jour à chaque livraison | API-03 |
| NFR-024 | Toute fonction est disponible par l'API et décrite dans OpenAPI | Définition de terminé | `CLAUDE.md` |
| NFR-026 | Un contrôle automatisé et régulier des versions des outils et des dépendances, dont les constats sont regroupés dans une seule issue ou pull request | Composer, image de base, actions d'intégration continue, avis de sécurité ; une seule issue ou PR, jamais une par dépendance | `docs/05` |

### 6.6 Langues

| ID | Exigence | Critère | Source |
| --- | --- | --- | --- |
| NFR-025 | Interface, documentation et messages d'erreur en français ; code, commentaires techniques et commits en anglais | Aucune exigence de multilinguisme | `CLAUDE.md` |

## 7. Périmètre et contraintes

### 7.1 Dans le périmètre

Cinq écrans développés : accueil du chef de projet, accueil du directeur,
dashboard Projets avec sa liste, fiche projet, point hebdomadaire. Imports
CSV, API complète, synthèse par l'IA, déploiement de démonstration.

### 7.2 Hors périmètre

Repris tel quel de `docs/01` :

- Dashboards Staffing et Finance, budget, compétences et carrière.
- Avenants, suivi technique des dépôts de code, pouls d'équipe.
- Synchronisation automatique avec des outils tiers, e-mails, délégations.
- Accueils finance et administrateur. L'administration se limite aux comptes et aux imports.

`dashboard-staffing.html` et `dashboard-finance.html` sont maquettés mais non
développés. L'accueil du directeur affiche leur résumé ; les liens « Analyser
le staffing » et « Analyser la finance » restent visibles mais désactivés, avec
la mention « Bientôt disponible ».

### 7.3 Contraintes

Les 40 contraintes sont listées et référencées dans
`project-management/analysis/constraints.md`. Les plus structurantes :

| Type | Contrainte | Conséquence |
| --- | --- | --- |
| Technique | PHP 8.6, repli sur 8.5 si une dépendance bloque | Compatibilité à vérifier avant de figer `composer.json` |
| Technique | Une règle de calcul à un seul endroit | Interdit de recalculer dans un contrôleur ou un gabarit |
| Technique | Couverture de branches produite par Xdebug seulement, et collectée hors de FrankenPHP | pcov est non thread-safe et non supporté par FrankenPHP ; PHPUnit s'exécute par le SAPI CLI |
| Données | Données fictives uniquement, aucun nom réel, aucun secret | Aucun export réel dans le dépôt |
| Données | Anonymisation avant tout envoi à l'IA, notes comprises | Test automatique sur chaque requête |
| Méthode | Une évolution modifie d'abord la spécification, puis le code | Ce PRD ne crée pas d'exigence nouvelle |
| Méthode | Rien hors périmètre ; une idée utile va dans `docs/06` | Pas d'exigence P2 |
| Ressource | Une seule équipe ; l'auteur seul ne peut conclure PT-04 ni PT-05 | De vrais utilisateurs sont nécessaires |
| Ressource | Plafond mensuel sur le coût de l'IA | Au-delà, l'IA s'arrête, pas l'application |

### 7.4 Hypothèses

1. Les versions de la pile, datées de décembre 2026, sont encore disponibles et compatibles entre elles.
2. Le jeu de données fictif et `data/resultats_attendus.json` font foi pour les tests de calcul.
3. Les maquettes HTML validées reflètent l'intention d'interface ; en cas de contradiction, la spécification l'emporte et la contradiction est signalée.
4. Un seul fournisseur d'IA suffit au prototype, derrière une interface qui permet d'en changer.

### 7.5 Dépendances

| Dépendance | Type | Statut |
| --- | --- | --- |
| Accord de l'organisation pour les tests sur données réelles (PT-01 à PT-03) | Externe | Non obtenu ; hors de ce dépôt |
| De vrais utilisateurs pour conclure PT-04 et PT-05 | Externe | À organiser — bloque la décision de fin de prototype |
| ADR-06, choix de la bibliothèque de graphiques | Interne | Ouvert ; seul ADR sans position de départ |
| Les six autres ADR de `docs/05` | Interne | Position de départ établie, rédaction à faire |
| Plateforme de démonstration (Railway ou équivalent) | Externe | À confirmer : FrankenPHP et PostgreSQL |
| Fournisseur d'IA | Externe | À choisir (ADR-07) |

## 8. Étapes

### 8.1 Ordre de réalisation

Repris de `README.md`. Commencer par les calculs évite de construire des
écrans sur des chiffres faux.

1. **Socle et calculs** : projet Symfony, intégration continue, import des fichiers, règles de calcul testées contre `data/resultats_attendus.json`.
2. **Projets** : dashboard Projets et fiche projet, droits des deux profils.
3. **Saisie** : point hebdomadaire, reste à faire, notes, demande d'arbitrage.
4. **Accueils** : accueil du chef de projet, puis accueil du directeur.
5. **Synthèse par l'IA**, déploiement de démonstration et bilan.

### 8.2 Jalons

**Aucune date n'est fixée.** La spécification n'en donne aucune, et en inventer
une ici reviendrait à produire un engagement qui ne vient pas du projet.

| Jalon | Contenu | Date |
| --- | --- | --- |
| M1 | PRD relu et accepté | À fixer |
| M2 | ADR rédigés, spécification technique écrite | À fixer |
| M3 | Socle et calculs : tests verts contre `resultats_attendus.json` | À fixer |
| M4 | Les cinq écrans conformes à leur maquette, droits testés sur les deux accès | À fixer |
| M5 | Démonstration déployée, PT-04 et PT-05 passés **avec de vrais utilisateurs** | À fixer |
| M6 | Bilan et décision de fin de prototype | À fixer |

## 9. Risques

Registre complet et motivé dans
`project-management/analysis/risks-opportunities.md` (17 risques, 5
opportunités). Les cinq qui pèsent sur ce PRD :

| ID | Risque | Impact | Parade | Exigence |
| --- | --- | --- | --- | --- |
| R-01 | PT-04 et PT-05 conclus par l'auteur seul : le prototype est déclaré concluant sans l'avoir été | Élevé | Refaire les deux tests avec de vrais utilisateurs avant toute décision | — (organisationnel) |
| R-04 | Un chiffre diverge entre l'accueil et un dashboard | Élevé | Mêmes calculs partout, règle à un seul endroit | FR-014, NFR-010 |
| R-10 | Un projet reste vert alors qu'un seuil critique est franchi | Élevé | Recalcul à chaque import ou saisie ; aucune saisie ne masque le rouge | FR-020 |
| R-12 | Un droit correct à l'écran mais permissif dans l'API ou un export | Élevé | Droits côté serveur, tests sur les deux accès | FR-028, NFR-004 |
| R-05 | Un nom de personne ou de client part vers le fournisseur d'IA | Élevé | Remplacement par des codes, test automatique sur chaque requête | FR-038 |

## 10. Traçabilité

Les 41 exigences fonctionnelles de `docs/01-specification-prototype.md` sont
reprises une pour une :

| Famille | Références d'origine | FR correspondants |
| --- | --- | --- |
| Projets | PRJ-01 à PRJ-08 | FR-001 à FR-006 |
| Suivi hebdomadaire | PRJ-11 à PRJ-17 | FR-007 à FR-011 |
| Dashboards | DAS-01, DAS-02, DAS-05 | FR-012 à FR-014 |
| Accueils | ACC-01 à ACC-12 | FR-015 à FR-022 |
| Imports | INT-01 à INT-05 | FR-023 à FR-026 |
| API | API-01 à API-03 | FR-027 à FR-029 |
| Interface | DES-01 à DES-05 | FR-030 à FR-034 |
| Aide par l'IA | IA-01, IAG-01 à IAG-08 | FR-035 à FR-041 |

Aucune exigence de `docs/01` n'est absente de ce PRD, et aucun `FR-xxx` ne
porte d'exigence que `docs/01` ne contient pas.
