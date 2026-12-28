# Données

## Objets du prototype

| Module | Objets |
| --- | --- |
| Projet | Client, projet, lot, jalon, échéance, reste à faire |
| Suivi | Point hebdomadaire, cotation, note, demande d'arbitrage, réponse |
| Temps et staffing | Collaborateur, profil, temps, affectation, besoin, absence |
| Finance | Coût journalier par profil, CA mensuel |
| Intégration | Source, import, correspondance d'identifiants, anomalie |
| Pilotage | Seuil, statut calculé, alerte |
| Accès | Utilisateur, rôle, journal |

Le statut calculé est historisé à chaque changement, avec le critère qui l'a déclenché. Sans cet historique, la question « depuis quand ce projet est-il rouge ? » n'a pas de réponse. La table est décrite dans « Historique des statuts » ci-dessous.

Les seuils de statut sont des paramètres de configuration (`config/packages/pilotage.yaml`), pas une table : ils changent au déploiement, pas à la saisie. Qui peut les modifier, et s'il faut en tracer l'historique, reste une question ouverte de US-007.

## Fichiers d'import

Format commun : CSV, UTF-8, séparateur `;`, décimales avec un point, dates `AAAA-MM-JJ`, première ligne d'en-têtes. Une semaine est désignée par la date de son lundi.

| Fichier | Une ligne représente | Clé d'unicité |
| --- | --- | --- |
| `collaborateurs.csv` | Une personne | `id` |
| `couts_profils.csv` | Un coût par profil et date d'effet | `profil`, `valable_a_partir_du` |
| `projets.csv` | Un projet | `id` |
| `temps.csv` | Les jours d'une personne sur un projet, une semaine | `id` |
| `reste_a_faire.csv` | Une saisie par lot et par date | `projet_id`, `lot`, `date_saisie` |
| `affectations.csv` | Les jours prévus d'une personne sur un projet, une semaine | `collaborateur_id`, `projet_id`, `semaine_du`, `statut` |
| `besoins.csv` | Les jours nécessaires par projet, semaine et profil | `projet_id`, `semaine_du`, `profil` |
| `absences.csv` | Les jours d'absence d'une personne, une semaine | `collaborateur_id`, `semaine_du` |
| `echeances.csv` | Une échéance de facturation | `projet_id`, `libelle`, `date_prevue` |
| `points_hebdomadaires.csv` | Un point publié | `projet_id`, `semaine` |
| `arbitrages.csv` | Une demande ouverte | `projet_id`, `demande_le`, `type` |
| `notes.csv` | Une note | Aucune : import initial seulement |
| `ca_mensuel.csv` | Le CA produit d'un mois clos | `mois` |

## Règles d'import

- Une ligne déjà connue est mise à jour, jamais dupliquée.
- Une ligne en erreur est rejetée et listée ; les autres lignes sont importées.
- Un identifiant inconnu crée une anomalie, pas un nouvel objet.
- Un import ne supprime rien. Une ligne absente du nouveau fichier est signalée.
- Chaque import garde sa date, son auteur, son nombre de lignes et ses rejets.

## Rapprochement des identifiants

Un fichier désigne un projet ou un collaborateur par son identifiant (`projet_id`, `collaborateur_id`). Le rapprochement avec le référentiel suit toujours le même ordre, et rien d'autre :

1. L'identifiant tel qu'il est écrit existe : il est retenu.
2. Sinon, on le retaille et on le met en majuscules — espaces, espaces insécables et tabulations aux deux extrémités retirés, casse ignorée — et le résultat existe : il est retenu, et **le rapprochement est signalé** (anomalie tolérée « identifiant rapproché »).
3. Sinon, l'identifiant est inconnu : la ligne est rejetée, une anomalie est créée sur l'identifiant normalisé, **aucun objet n'est créé**.

Rien n'est deviné au-delà : `P 003` (espace à l'intérieur) et `P03` (zéro manquant) sont inconnus. Une cellule vide n'est pas un identifiant inconnu : c'est une ligne invalide. Seuls les identifiants de référence sont rapprochés ; la clé de la ligne (`id`) est prise telle qu'elle est écrite.

## Anomalies d'un import

Une anomalie a un type, un niveau, un numéro de ligne (l'en-tête est la ligne 1) ou une clé, et un message en français qui nomme la donnée à corriger. Le niveau dit si la ligne passe.

| Type | Niveau | Quand | Message type |
| --- | --- | --- | --- |
| `identifiant_inconnu` | Bloquante | Projet ou collaborateur absent du référentiel | Projet inconnu : P099. Anomalie créée, aucun objet créé. |
| `ligne_invalide` | Bloquante | Cellule illisible, colonne en trop ou en moins, date hors format | Colonne « semaine_du » : date invalide « 2026-13-45 » |
| `cle_en_conflit` | Bloquante | Même clé deux fois dans le fichier, contenu différent | Clé « T1 » déjà présente ligne 2 avec un contenu différent. |
| `doublon_exact` | Tolérée | Même clé et même contenu deux fois dans le fichier | Doublon exact, ligne ignorée (déjà lue ligne 5). |
| `identifiant_rapproche` | Tolérée | Rapprochement de l'étape 2 | Projet « p003 » rapproché de P003 (espaces et casse ignorés). |
| `ligne_absente` | Tolérée | Clé du précédent import, absente de celui-ci | La ligne « T2 » figurait au précédent import et manque à celui-ci. |

Une anomalie bloquante empêche la ligne d'entrer dans les totaux ; une anomalie tolérée la laisse passer (ou, pour un doublon, n'en importe qu'un exemplaire) avec une réserve visible. Un fichier dont les colonnes manquent ou qui est vide est refusé en bloc : aucun import n'est enregistré. Rejouer un fichier redonne les mêmes anomalies, et le nombre d'anomalies sur identifiant inconnu ne change pas.

## Jeu fictif

Les fichiers décrivent 12 projets, 28 personnes et 26 semaines de temps, du 20 juillet 2026 au 17 janvier 2027. Le staffing couvre 8 semaines à partir du 18 janvier 2027.

`resultats_attendus.json` contient les valeurs à retrouver par projet, pour le portefeuille, le staffing et la facturation. Il a été recalculé à partir des CSV, séparément de leur génération.

| Repère | Valeur |
| --- | --- |
| Projets rouges, orange, verts | 3, 3, 6 |
| Atterrissage total | 3 354 jours pour 3 220 vendus |
| Marge vendue, à terminaison | 34,3 %, 31,6 % |
| Marge perdue sur les projets rouges | 44 280 € |
| Intercontrat des semaines 4 à 7 | 7,7 %, 11,5 %, 12,5 %, 18,2 % |
| Besoins non couverts, semaines 4 à 7 | 16 jours |

Limites du jeu :

- Les accents, montants et dates sont propres. Un export réel ne le sera pas : c'est le rôle des cas limites.
- Le taux d'activité (79 %) et les temps manquants de l'accueil du chef de projet sont illustratifs. Aucun fichier ne permet de les recalculer ; ne pas les développer dans le prototype.
- Le nombre de notes sans réponse et la liste des actions échues sont aussi illustratifs.
- Les 9 points hebdomadaires de la semaine 2 laissent 3 projets sans point : P006, P007 et P011.

## Historique des statuts

Table `historique_statuts`, propriété du module Suivi : seul Suivi y écrit, par son interface d'écriture ; Pilotage, qui reste du PHP pur, n'y touche pas.

Une ligne est ajoutée **quand le statut calculé d'un projet change**, jamais à chaque lecture : une fiche consultée vingt fois ne produit qu'une ligne. La première ligne d'un projet n'a pas d'ancien statut.

| Colonne | Type | Contenu |
| --- | --- | --- |
| `id` | `BIGINT`, identité | Ordre d'insertion, qui départage deux changements d'un même jour |
| `projet_id` | `VARCHAR(8)`, non nul | Le projet |
| `calcule_le` | `DATE`, non nul | Jour du calcul, au sens de la date de référence de l'application |
| `ancien_statut` | `VARCHAR(10)`, nul à la première ligne | `vert`, `orange` ou `rouge` |
| `nouveau_statut` | `VARCHAR(10)`, non nul | `vert`, `orange` ou `rouge` |
| `critere_declencheur` | `VARCHAR(40)`, nul | Clé du critère qui fixe le statut (`derive`, `ecart_marge`, `echeance_non_facturee`, `reste_a_faire_non_actualise`, `consomme_superieur_vendu`) ; nul au vert, ou quand seule une donnée manquante rend le projet orange |
| `motifs` | `JSONB`, non nul | Tous les critères franchis, du plus grave au moins grave : critère, statut, valeur mesurée, seuil franchi, unité. Les critères non évaluables y figurent avec leur motif |

Aucune clé étrangère vers `projets` : l'historique d'un projet supprimé est conservé, et l'import réécrit `projets` par mise à jour.

L'historique est en ajout seul : une ligne n'est jamais modifiée ni supprimée, et un retour sous le seuil ajoute une ligne sans toucher aux précédentes.

Mesure sur 20 000 lignes (100 projets, 200 changements chacun, transaction annulée) : la lecture du dernier statut d'un projet touche 3 pages avec l'index et 167 sans, la lecture de l'historique d'un projet passe par le même index. Sur le jeu fictif, PostgreSQL balaie la table, comme pour `temps`.

Le droit de lire l'historique est celui de lire le statut courant du projet : un chef de projet ne voit que ses projets, le directeur les voit tous, et un projet non possédé répond 404.

## Index

Les index suivent les lectures réelles, pas les clés étrangères par principe.

| Table | Index | Lecture servie |
| --- | --- | --- |
| `temps` | `(projet_id, semaine_du)` | Le temps consommé d'un projet jusqu'à une date, lu par le calcul comme par le coût |
| `historique_statuts` | `(projet_id, calcule_le, id)` | Le dernier statut d'un projet, lu à chaque calcul pour décider d'écrire ou non, et son historique dans l'ordre des dates |
| `affectations` | `(semaine_du, statut)` | Le staffing d'une fenêtre de huit semaines, ferme et provisoire distingués (US-013). L'index sert la fenêtre de semaines ; le projet se filtre ensuite sur la clé primaire |

Chaque lecture de `temps` filtre sur `projet_id` : la fiche projet, le portefeuille et
le coût par profil. C'est le premier point de rupture connu de l'architecture de
lecture d'ADR-03, qui calcule à chaque affichage au lieu de stocker des agrégats.

Un index ne se pose pas sans mesure. Au volume de référence d'ADR-03 — 50 personnes,
100 projets, 5 ans, soit 26 000 lignes — son effet se lit dans
`tests/Performance/ReadTimeMeasurementTest.php`. Sur le jeu fictif, qui tient en
quelques centaines de lignes, PostgreSQL balaie la table et n'utilise aucun index :
c'est son choix correct, pas un défaut.

## Cas limites

| Fichier | Contenu | Résultat attendu |
| --- | --- | --- |
| `cas-limites/projets.csv` | 6 projets, L001 à L006 | Voir `attendus.csv` |
| `cas-limites/temps.csv` | Temps, dont un doublon exact et un projet inconnu | Doublon ignoré, projet inconnu en anomalie |
| `cas-limites/reste_a_faire.csv` | Saisies récentes, anciennes ou absentes | Statuts selon l'ancienneté |
| `cas-limites/attendus.csv` | Statut et motif par projet | À reproduire à l'identique |

## Lots admis (US-011, PRJ-03)

Le lot est une **liste fermée**, arbitrée par le Product Owner le 27/12/2026. La liste est commune à tous les projets et reprend les lots du jeu fictif (`data/reste_a_faire.csv`) :

| Lot |
| --- |
| `Global` |
| `Développement` |
| `Reprise de données` |
| `Recette` |

La valeur est comparée exactement, après retrait des espaces aux deux extrémités : la casse et les accents comptent. Rien n'est deviné ni corrigé. Ajouter un lot commence par modifier cette liste.

La vérification est faite côté serveur, à l'identique à l'écran, à l'API et à l'import. Une valeur hors liste est **refusée**, avec le même message aux trois entrées, et **aucune écriture** n'a lieu :

> Lot inconnu : « Recete ». Lots admis : Global, Développement, Reprise de données, Recette.

- À l'écran, le message porte sur le champ « lot » ; à l'API, la réponse est une erreur de validation (HTTP 422) sur ce champ.
- À l'import de `reste_a_faire.csv`, la ligne est rejetée avec une anomalie bloquante `ligne_invalide` portant ce message ; les autres lignes sont importées (« Règles d'import »).
- Les saisies déjà enregistrées, y compris sous un lot hors liste, restent lisibles.

## Saisie du reste à faire (US-011, PRJ-03)

La table `reste_a_faire` est historisée par sa clé `(projet_id, lot, date_saisie)` : une saisie d'un autre jour s'ajoute, une saisie du même jour remplace celle que son auteur a lue.

- **Auteur** : l'identifiant du collaborateur pour un chef de projet, celui du compte pour le directeur (dont l'ajustement est ainsi tracé comme venant de lui). Il vient du serveur, jamais du corps de la requête.
- **Date** : la date de référence de l'application, injectée ; jamais l'horloge, jamais le formulaire.
- **Valeur** : un nombre de jours, zéro ou plus, deux décimales au plus, 99 999,99 au plus. La virgule et le point sont acceptés. Toute autre valeur est refusée avec un message en français et rien n'est écrit.
- **Concurrence** : la saisie porte la valeur que le lot avait pour la date du jour quand son auteur l'a lue (`valeur_precedente`, absente si le lot n'avait pas de saisie ce jour-là). Si la ligne a changé entre-temps, la saisie est refusée en conflit (HTTP 409) et la valeur enregistrée est conservée. L'écriture est un seul `INSERT … ON CONFLICT DO UPDATE … WHERE jours = valeur_precedente`, sans lecture préalable.
- **Total retenu** : inchangé (docs/02), la dernière date de saisie du projet, tous lots confondus. Un lot qui n'a pas de saisie à cette date ne compte donc pas dans le total : l'écran le signale.
